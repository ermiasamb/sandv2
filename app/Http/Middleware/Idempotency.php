<?php
namespace App\Http\Middleware;
use App\Models\SyncReceipt;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\File\UploadedFile;
class Idempotency
{
    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->method(), ['POST', 'PATCH', 'PUT'], true) || ! $request->header('Idempotency-Key') || ! $request->user()) return $next($request);
        $key = (string) $request->header('Idempotency-Key'); if (strlen($key) > 128) return response()->json(['message' => 'Idempotency-Key must be at most 128 characters.'], 422);
        $hash = hash('sha256', $request->method().' '.$request->path().' '.json_encode($this->canonical($request->all()), JSON_THROW_ON_ERROR)); $user = $request->user(); $lock = Cache::lock('idempotency:'.$user->organization_id.':'.$user->id.':'.$key, 15);
        return $lock->block(10, function () use ($request, $next, $user, $key, $hash) {
            $existing = SyncReceipt::where('organization_id', $user->organization_id)->where('user_id', $user->id)->where('key', $key)->first();
            if ($existing) { if ($existing->request_hash !== $hash) return response()->json(['message' => 'Idempotency-Key was already used for a different request.'], 409); return response()->json($existing->response, $existing->status); }
            return DB::transaction(function () use ($request, $next, $user, $key, $hash) { $response = $next($request); if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) { $body = json_decode($response->getContent(), true); if (is_array($body)) SyncReceipt::create(['organization_id' => $user->organization_id, 'user_id' => $user->id, 'key' => $key, 'request_hash' => $hash, 'status' => $response->getStatusCode(), 'response' => $body]); } return $response; });
        });
    }
    private function canonical(mixed $value): mixed
    {
        if ($value instanceof UploadedFile) return ['name' => $value->getClientOriginalName(), 'size' => $value->getSize(), 'sha256' => hash_file('sha256', $value->getRealPath())];
        if (! is_array($value)) return $value;
        if (! array_is_list($value)) ksort($value);
        return array_map(fn ($item) => $this->canonical($item), $value);
    }
}
