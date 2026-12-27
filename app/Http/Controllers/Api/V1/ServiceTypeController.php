<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Resources\Api\V1\ServiceTypeResource;
use App\Models\ServiceType;
use Illuminate\Http\Request;
class ServiceTypeController { public function index(Request $request) { return ServiceTypeResource::collection(ServiceType::visibleTo($request->user())->orderBy('name')->paginate(25)); } }
