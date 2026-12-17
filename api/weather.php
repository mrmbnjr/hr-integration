<?php

header("Content-Type: application/json");


$API_KEY = "8396c0ee6cc04df7894130146261309";


$lat = $_GET['lat'] ?? null;
$lon = $_GET['lon'] ?? null;
$location = $_GET['location'] ?? null;



if($location){

$query = urlencode($location);


}
elseif($lat && $lon){

$query = $lat.",".$lon;


}
else{


echo json_encode([

"error"=>"Missing location"

]);


exit;


}

$url =
"https://api.weatherapi.com/v1/forecast.json?key="
.$API_KEY.
"&q="
.$query.
"&days=7&aqi=no&alerts=yes";


$curl = curl_init();


curl_setopt_array($curl,[

CURLOPT_URL=>$url,

CURLOPT_RETURNTRANSFER=>true,

CURLOPT_TIMEOUT=>10

]);



$result = curl_exec($curl);


if($result === false){

echo json_encode([
    "error"=>"Curl failed",
    "message"=>curl_error($curl)
]);

exit;

}



$httpCode =
curl_getinfo(
$curl,
CURLINFO_HTTP_CODE
);



curl_close($curl);





if($httpCode != 200){


echo json_encode([

"error"=>"Weather API failed",

"status"=>$httpCode,

"message"=>$result

]);


exit;

}




echo $result;


?>