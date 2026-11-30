<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ConsultationRequest extends Model {
    protected $fillable = ['customer_name','phone','email','topic','message','status','request_id','request_hash','product_id','province','box_quantity'];
    protected $hidden = ['request_id','request_hash'];
}
