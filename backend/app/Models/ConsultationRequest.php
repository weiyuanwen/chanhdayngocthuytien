<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ConsultationRequest extends Model {
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleted(function (self $request): void {
            WebsiteNotification::whereIn('event', ['website.consultation.created', 'website.newsletter.created'])
                ->where('record_id', $request->id)->whereNull('delivered_at')->whereNull('cancelled_at')
                ->update(['cancelled_at' => now()]);
        });
    }

    public const TOPIC_NEWSLETTER = 'newsletter';

    public const GROWING_REGIONS = ['Đắk Lắk', 'Lâm Đồng', 'Đắk Nông', 'Gia Lai', 'Kon Tum', 'Khác'];

    protected $fillable = ['customer_name','phone','email','topic','message','status','request_id','request_hash','product_id','province','box_quantity'];
    protected $hidden = ['request_id','request_hash'];
}
