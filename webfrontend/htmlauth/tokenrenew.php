<?php
// Keeps the Tesla access token fresh without any call to the vehicle.
//
// Called every 5 minutes from cron/cron.05min. The script exits immediately unless
// "Renew token automatically" is enabled on the settings page and the configured
// interval has elapsed. Including tesla_inc.php runs tesla_refreshtoken(), which
// exchanges the refresh token for a new access token if the current one expires
// soon. Only auth.tesla.com is contacted; the vehicle is never woken up.

include_once "loxberry_system.php";
include_once "loxberry_io.php";
require_once "loxberry_log.php";

require_once __DIR__ . "/defines.php";

// Cheap pre-check (no Tesla code loaded) - cron starts this every 5 minutes
$apidata = file_exists(APIFILE) ? json_decode(file_get_contents(APIFILE)) : null;
if (!is_object($apidata) || empty($apidata->token_poll)) {
	exit(0);
}
$interval = (isset($apidata->token_poll_interval) && is_numeric($apidata->token_poll_interval))
	? (int)$apidata->token_poll_interval : 60;
if ($interval < 5) { $interval = 5; }
if ($interval > 240) { $interval = 240; }

$stampfile = sys_get_temp_dir() . "/teslacmd_tokenrenew.last";
clearstatcache(true, $stampfile);
if (file_exists($stampfile) && (time() - filemtime($stampfile)) < ($interval * 60) - 30) {
	exit(0); // not due yet (30 s tolerance for cron jitter)
}
@touch($stampfile);

$is_cli = (php_sapi_name() === 'cli') ? 1 : 0;
$log = LBLog::newLog([ "name" => "TeslaCmd", "stderr" => $is_cli, "addtime" => 1] );
LOGSTART("Start Logging - tokenrenew.php");
LOGINF("tokenrenew.php: Automatic token renewal (interval " . $interval . " min).");

// Loading tesla_inc.php checks the token and refreshes it if needed
require_once __DIR__ . "/tesla_inc.php";

if (empty($token)) {
	LOGWARN("tokenrenew.php: No valid token available. Please log in again on the settings page.");
	exit(1);
}
LOGOK("tokenrenew.php: Token is valid.");
exit(0);
