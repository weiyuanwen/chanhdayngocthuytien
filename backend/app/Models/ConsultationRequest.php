<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ConsultationRequest extends Model {
    public const TOPIC_NEWSLETTER = 'newsletter';

    public const GROWING_REGIONS = ['Đắk Lắk', 'Lâm Đồng', 'Đắk Nông', 'Gia Lai', 'Kon Tum', 'Khác'];

    protected $fillable = ['customer_name','phone','email','topic','message','status','request_id','request_hash','product_id','province','box_quantity'];
    protected $hidden = ['request_id','request_hash'];
}
