<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ConsultationRequest extends Model {
    protected $fillable = ['customer_name','phone','email','topic','message','status'];
}
