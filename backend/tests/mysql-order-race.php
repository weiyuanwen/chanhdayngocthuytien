<?php
// Opt-in integration harness. Run only with compose.order-qa.yaml.
declare(strict_types=1);

use App\Models\Order;
use App\Models\ConsultationRequest;
use App\Models\Product;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
// Laravel's CLI exception renderer can exit zero for an uncaught exception
// outside Artisan; this standalone harness must fail the process explicitly.
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, (string)$error.PHP_EOL);
    exit(1);
});

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

check(getenv('NTT_ORDER_RACE') === '1' && app()->environment('testing')
    && config('database.default') === 'mysql'
    && config('database.connections.mysql.host') === 'race-db'
    && config('database.connections.mysql.database') === 'ntt_order_race'
    && !config('database.connections.mysql.url'), 'Refusing to run outside isolated QA database.');

if (($argv[1] ?? '') === 'worker') {
    [$directory, $index, $payload] = [$argv[2], $argv[3], json_decode(base64_decode($argv[4], true), true, 512, JSON_THROW_ON_ERROR)];
    $resource = ($argv[5] ?? 'orders') === 'consultations' ? 'consultations' : 'orders';
    $table = $resource === 'consultations' ? 'consultation_requests' : 'orders';
    // Pause every worker AFTER its first idempotency lookup. This proves
    // actual overlapping misses, not merely concurrent process startup.
    $miss = false;
    DB::listen(function (QueryExecuted $query) use ($directory, $index, &$miss, $table): void {
        if ($miss || !preg_match('/^select .*from [`"]?'.$table.'[`"]? .*request_id/i', $query->sql)) {
            return;
        }
        $miss = true;
        file_put_contents("$directory/ready-$index", '1');
        $deadline = microtime(true) + 30;
        while (!is_file("$directory/release")) {
            check(microtime(true) < $deadline, 'Barrier timeout');
            usleep(1000);
        }
    });
    $request = Request::create('/api/'.$resource, 'POST', [], [], [], [
        'CONTENT_TYPE'=>'application/json', 'HTTP_ACCEPT'=>'application/json',
    ], json_encode($payload, JSON_THROW_ON_ERROR));
    $kernel = app(HttpKernel::class);
    $started = microtime(true);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    echo json_encode(['status'=>$response->getStatusCode(), 'body'=>json_decode($response->getContent(), true), 'ms'=>round((microtime(true)-$started)*1000, 1), 'barrier'=>$miss], JSON_THROW_ON_ERROR);
    exit;
}

function race(array $payloads, string $resource = 'orders'): array
{
    $directory = sys_get_temp_dir().'/ntt-race-'.Str::uuid();
    check(mkdir($directory, 0700), 'Cannot create barrier directory');
    $processes = [];
    try {
        foreach ($payloads as $index => $payload) {
            $process = proc_open([PHP_BINARY, __FILE__, 'worker', $directory, (string)$index, base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), $resource],
                [0=>['pipe','r'], 1=>['file',"$directory/out-$index",'w'], 2=>['file',"$directory/err-$index",'w']], $pipes);
            check(is_resource($process), 'Cannot start worker');
            fclose($pipes[0]);
            $processes[$index] = $process;
        }
        $deadline = microtime(true) + 30;
        while (count(glob("$directory/ready-*")) !== count($payloads)) {
            foreach ($processes as $index=>$process) {
                check(proc_get_status($process)['running'], "Worker $index exited before barrier: ".file_get_contents("$directory/err-$index"));
            }
            check(microtime(true) < $deadline, 'Workers did not all reach the initial lookup');
            usleep(5000);
        }
        file_put_contents("$directory/release", '1');
        $results = [];
        $deadline = microtime(true) + 30;
        foreach ($processes as $index=>$process) {
            while (($status = proc_get_status($process))['running']) {
                check(microtime(true) < $deadline, 'Worker completion timeout');
                usleep(5000);
            }
            check($status['exitcode'] === 0, "Worker $index failed: ".file_get_contents("$directory/err-$index"));
            $result = json_decode(file_get_contents("$directory/out-$index"), true, 512, JSON_THROW_ON_ERROR);
            check($result['barrier'] === true, 'Worker did not reach barrier');
            if ($result['status'] >= 500) {
                fwrite(STDERR, file_get_contents("$directory/err-$index"));
            }
            $results[] = $result;
        }
        return $results;
    } finally {
        foreach ($processes as $process) {
            if (proc_get_status($process)['running']) {
                proc_terminate($process, 9);
            }
            proc_close($process);
        }
        foreach (glob("$directory/*") as $file) unlink($file);
        rmdir($directory);
    }
}

function statuses(array $results, array $expected): void
{
    $actual = array_column($results, 'status');
    sort($actual);
    sort($expected);
    check($actual === $expected, 'Unexpected HTTP statuses: '.json_encode($actual));
}

check(!DB::getSchemaBuilder()->hasTable('orders'), 'QA database is not fresh; tear down disposable stack first.');
check(app(ConsoleKernel::class)->call('migrate', ['--force'=>true]) === 0, 'Migration failed');
$product = Product::create(['name'=>'QA seedling','slug'=>'qa-seedling','price'=>2250000,'is_active'=>true]);
$payload = ['request_id'=>(string)Str::uuid(),'customer_name'=>'Synthetic QA','phone'=>'0900000000','address'=>'Synthetic QA','items'=>[['product_slug'=>$product->slug,'quantity'=>2,'unit_price'=>1]]];

$same = race(array_fill(0, 8, $payload));
statuses($same, [201,200,200,200,200,200,200,200]);
$ids = array_map(fn($r)=>$r['body']['order_number'], $same);
check(count(array_unique($ids)) === 1 && Order::count() === 1, 'Duplicate order created');
$order = Order::findOrFail($ids[0]);
check($order->subtotal === 4500000 && $order->items()->count() === 1 && (int)$order->items()->first()->unit_price === 2250000, 'Incorrect order snapshot');
echo "PASS same key: 8 simultaneous misses -> 1 created, 7 replays, 1 order / 1 line\n";

$conflict = [...$payload, 'request_id'=>(string)Str::uuid()];
$other = $conflict;
$other['items'][0]['quantity'] = 3;
$mixed = race([$conflict,$other]);
statuses($mixed, [201,409]);
check(Order::count() === 2 && DB::table('order_items')->count() === 2, 'Conflict created duplicate rows');
$winner = $mixed[0]['status'] === 201 ? $conflict : $other;
$winningOrder = Order::where('request_id',$conflict['request_id'])->firstOrFail();
check($winningOrder->subtotal === 2250000 * $winner['items'][0]['quantity'], 'Conflict changed the winner');
echo "PASS conflicting payloads: 2 simultaneous misses -> 1 created, 1 conflict\n";

$independent = array_map(fn()=>[...$payload,'request_id'=>(string)Str::uuid()], range(1,8));
$results = race($independent);
statuses($results, array_fill(0,8,201));
check(Order::count() === 10 && DB::table('order_items')->count() === 10, 'Independent requests lost or duplicated');
echo "PASS distinct keys: 8 simultaneous misses -> 8 orders\n";

$invalid = [...$payload,'request_id'=>(string)Str::uuid(),'items'=>[$payload['items'][0],['product_slug'=>'missing','quantity'=>1]]];
statuses(race(array_fill(0,4,$invalid)), array_fill(0,4,422));
check(Order::count() === 10 && DB::table('order_items')->count() === 10, 'Invalid request leaked partial rows');
echo "PASS invalid payload: 4 simultaneous misses -> 4 validation failures, no partial rows\n";
echo "PASS all 22 requests; 10 committed orders and 10 lines in disposable MySQL\n";

$consult = ['request_id'=>(string)Str::uuid(),'customer_name'=>'Synthetic QA','phone'=>'0900000000','topic'=>'technical','message'=>'QA consultation only'];
$sameConsult = race(array_fill(0, 4, $consult), 'consultations');
statuses($sameConsult, [201,200,200,200]);
check(count(array_unique(array_map(fn($r)=>$r['body']['request_number'], $sameConsult))) === 1 && ConsultationRequest::count() === 1, 'Duplicate consultation created');
$conflictConsult = [...$consult, 'request_id'=>(string)Str::uuid()];
statuses(race([$conflictConsult,[...$conflictConsult,'message'=>'Other payload']], 'consultations'), [201,409]);
check(ConsultationRequest::count() === 2, 'Conflicting consultation created a second row');
echo "PASS 6 concurrent consultation requests; 2 committed rows, no duplicates\n";
