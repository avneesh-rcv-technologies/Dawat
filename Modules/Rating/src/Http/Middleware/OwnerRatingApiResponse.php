<?php

namespace Modules\Rating\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class OwnerRatingApiResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');
        try {
            $response = $next($request);
        } catch (HttpResponseException $exception) {
            $response = $exception->getResponse();
        } catch (ValidationException $exception) {
            $response = response()->json(['success' => false, 'message' => $exception->getMessage(), 'errors' => $exception->errors()], 422);
        } catch (AuthenticationException $exception) {
            $response = response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        } catch (ModelNotFoundException $exception) {
            $response = response()->json(['success' => false, 'message' => 'Restaurant or food item rating not found.'], 404);
        } catch (HttpExceptionInterface $exception) {
            $code = $exception->getStatusCode();
            $response = response()->json(['success' => false, 'message' => $code === 404
                ? 'Restaurant or food item rating not found.' : ($exception->getMessage() ?: 'Request denied.')], $code);
        } catch (\Throwable $exception) {
            Log::error('Owner rating API failed.', ['exception_class' => get_class($exception)]);
            $response = response()->json(['success' => false, 'message' => 'Unable to process the rating request. Please try again.'], 500);
        }
        if ($response instanceof JsonResponse && $response->getStatusCode() >= 400) {
            $data = $response->getData(true);
            $message = match ($response->getStatusCode()) {
                401 => 'Unauthenticated.',
                404 => 'Restaurant or food item rating not found.',
                500 => 'Unable to process the rating request. Please try again.',
                default => $data['message'] ?? 'Request denied.',
            };
            $response->setData(['success' => false, 'message' => $message,
                ...(isset($data['retry_after']) ? ['retry_after' => $data['retry_after']] : []),
                ...(isset($data['errors']) ? ['errors' => $data['errors']] : [])]);
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
