<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class TeacherOnly {
 public function handle(Request $request,Closure $next): Response {
  if(!auth()->check())return redirect()->route('homework.teacher.login');
  abort_unless(auth()->user()->is_active && auth()->user()->role==='teacher',403);
  return $next($request);
 }
}
