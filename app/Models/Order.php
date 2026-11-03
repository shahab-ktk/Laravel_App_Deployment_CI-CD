<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class Order extends Model {public const STATUSES=['pending','confirmed','processing','shipped','delivered','cancelled'];protected $fillable=['user_id','order_number','customer_name','customer_email','phone','delivery_address','notes','payment_method','total','status'];protected function casts():array{return ['total'=>'decimal:2'];}public function user():BelongsTo{return $this->belongsTo(User::class);}public function items():HasMany{return $this->hasMany(OrderItem::class);}}
