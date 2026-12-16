<?php
namespace App\Http\Controllers\Admin;
use App\Models\DeviceRegistration;use App\Models\PushCampaign;use Illuminate\Support\Facades\DB;
class DashboardController {
 public function index(\Illuminate\Http\Request $request){
  $total=DeviceRegistration::where('analytics_consent',true)->count();
  $active7=DeviceRegistration::where('analytics_consent',true)->where('last_seen_at','>=',now()->subDays(7))->count();
  $active30=DeviceRegistration::where('analytics_consent',true)->where('last_seen_at','>=',now()->subDays(30))->count();
  $pushReady=DeviceRegistration::where('push_opt_in',true)->where('notifications_enabled',true)->whereNotNull('fcm_token')->count();
  $countries=DeviceRegistration::where('analytics_consent',true)->selectRaw("COALESCE(country_code, '??') as code, COUNT(*) as count")
   ->groupBy('country_code')->orderByDesc('count')->get();
  $importedInstalls=DB::table('store_install_reports')->sum('installs');
  $campaigns=PushCampaign::latest()->orderByDesc('id')->paginate(\App\Support\AdminGrid::size($request,'campaigns_page'),['*'],'campaigns_page')->withQueryString();
  return view('admin.dashboard',compact('total','active7','active30','pushReady','countries','campaigns','importedInstalls'));
 }
}
