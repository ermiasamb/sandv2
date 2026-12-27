<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SyncReceipt extends Model { protected $fillable = ['organization_id', 'user_id', 'key', 'request_hash', 'status', 'response']; protected $casts = ['response' => 'array']; }
