<?php

class google_news{
	
	public function __construct(){
		
		include "lib/backend.php";
		$this->backend = new backend("google");
		
		include "lib/fuckhtml.php";
		$this->fuckhtml = new fuckhtml();
	}
	
	private function get($proxy, $url, $get = []){
		
		$curlproc = curl_init();
		
		if($get !== []){
			$get = http_build_query($get);
			$url .= "?" . $get;
		}
		
		curl_setopt($curlproc, CURLOPT_URL, $url);
		
		// http2 bypass
		curl_setopt($curlproc, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
		
		$headers =
			["User-Agent: " . config::USER_AGENT,
			"Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
			"Accept-Language: en-US,en;q=0.5",
			"Accept-Encoding: gzip, deflate, br, zstd",
			"DNT: 1",
			"Sec-GPC: 1",
			"Connection: keep-alive",
			"Upgrade-Insecure-Requests: 1",
			"Sec-Fetch-Dest: document",
			"Sec-Fetch-Mode: navigate",
			"Sec-Fetch-Site: none",
			"Sec-Fetch-User: ?1",
			"Priority: u=0, i"];
		
		$this->backend->assign_proxy($curlproc, $proxy, true);
		
		// they like to add stupid parameters but only some of the time
		curl_setopt($curlproc, CURLOPT_FOLLOWLOCATION, true);
		
		curl_setopt($curlproc, CURLOPT_ENCODING, ""); // default encoding
		curl_setopt($curlproc, CURLOPT_HTTPHEADER, $headers);
		
		curl_setopt($curlproc, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curlproc, CURLOPT_SSL_VERIFYHOST, 2);
		curl_setopt($curlproc, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($curlproc, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($curlproc, CURLOPT_TIMEOUT, 30);
		
		$data = curl_exec($curlproc);
		
		if(curl_errno($curlproc)){
			throw new Exception(curl_error($curlproc));
		}
		
		curl_close($curlproc);
		return $data;
	}
	
	private function post($proxy, $url, $get = [], $post = ""){
		
		$curlproc = curl_init();
		
		if($get !== []){
			$get = http_build_query($get);
			$url .= "?" . $get;
		}
		
		curl_setopt($curlproc, CURLOPT_URL, $url);
		
		// http2 bypass
		curl_setopt($curlproc, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
		
		$headers =
			["User-Agent: " . config::USER_AGENT,
			"Accept: */*",
			"Accept-Language: en-CA,en-US;q=0.9,en;q=0.8",
			"Accept-Encoding: gzip, deflate, br, zstd",
			"Content-Type: application/x-www-form-urlencoded;charset=utf-8",
			"Content-Length: " . strlen($post),
			"Referer: https://news.google.com/",
			"x-same-domain: 1",
			"Origin: https://news.google.com",
			"DNT: 1",
			"Sec-GPC: 1",
			"Sec-Fetch-Dest: empty",
			"Sec-Fetch-Mode: cors",
			"Sec-Fetch-Site: same-origin",
			"Connection: keep-alive",
			"Alt-Used: news.google.com",
			"TE: trailers"];
		
		$this->backend->assign_proxy($curlproc, $proxy, true);
		
		curl_setopt($curlproc, CURLOPT_POST, true);
		curl_setopt($curlproc, CURLOPT_POSTFIELDS, $post);
		
		curl_setopt($curlproc, CURLOPT_ENCODING, ""); // default encoding
		curl_setopt($curlproc, CURLOPT_HTTPHEADER, $headers);
		
		curl_setopt($curlproc, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curlproc, CURLOPT_SSL_VERIFYHOST, 2);
		curl_setopt($curlproc, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($curlproc, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($curlproc, CURLOPT_TIMEOUT, 30);
		
		$data = curl_exec($curlproc);
		
		if(curl_errno($curlproc)){
			throw new Exception(curl_error($curlproc));
		}
		
		curl_close($curlproc);
		return $data;
	}
	
	function resolve($id, $signature){
		
		$sig_status = $this->backend->hmac_verify(4, "google_news,{$id}", $signature);
		
		if($sig_status["valid"] === false){
			
			throw new Exception("[Signature] " . $sig_status["reason"]);
		}
		
		// first, get the main page parameters
		// https://news.google.com/rss/articles/CBMinAFBVV95cUxNLUYxZGRkQ1FtYWhMWktmYzhZNEZnaWI4YndleGthWTBpUmdzLWNPS3F0aWhtUWFOa1VoWER6Zk9URmRLTXZBV2JkVGVQZTF3ZDRWdlp5RTBwU2dxQUNQeGJmX3p4aUl2SmhnS0xQSWJVeVpzT0hkaWdldmdPMjBIdFMxVG10OXlGNGxkS3pBdlB3QlE2Nk9DbEhZTTE?oc=5
		
		$ip = $this->backend->get_ip();
		
		$html =
			$this->get(
				$ip,
				"https://news.google.com/rss/articles/{$id}",
				[
					"oc" => 5,
					"hl" => "en-US",
					"gl" => "US",
					"ceid" => "US:en"
				]
			);
		
		$this->fuckhtml->load($html);
		
		$captcha_probe =
			$this->fuckhtml
			->getElementsByTagName(
				"title"
			);
		
		if(
			count($captcha_probe) !== 0 &&
			strtolower(
				$this->fuckhtml
				->getTextContent(
					$captcha_probe[0]
				)
			) == "sorry..."
		){
			
			throw new Exception("Google blocked the scraper");
		}
		
		$c_wiz =
			$this->fuckhtml
			->getElementsByTagName(
				"c-wiz"
			);
		
		if(count($c_wiz) === 0){
			
			throw new Exception("Failed to grep c-wiz object");
		}
		
		if(!isset($c_wiz[0]["attributes"]["data-p"])){
			
			throw new Exception("Failed to grep c-wiz data-p attribute");
		}
		
		$data =
			json_decode(
				$this->fuckhtml
				->extract_json(
					str_replace(
						"%.@.",
						"[",
						$this->fuckhtml
						->getTextContent(
							$c_wiz[0]["attributes"]["data-p"]
						)
					)
				),
				true
			);
		
		
		// things to extract
		// f.sid 5487611284136427656
		// _reqid 76013
		// ?? timestamp 1718112850
		// ?? timestamp offset? 1039672891
		// ?? identifier AdwtSYO5KPoEvZV76_hfByzp9ovU
		
		$sid = 5487611284136427656;
		$reqid = 76013;
		$timestamp = $data[6];
		$timestamp_offset = $data[0][7];
		$identifier = $data[7];
		
		$html =
			$this->post(
				$ip,
				"https://news.google.com/_/DotsSplashUi/data/batchexecute",
				[
					"rpcids" => "Fbv4je",
					"source-path" => "/rss/articles/{$id}",
					"f.sid" => $sid,
					"bl" => "boq_dotssplashserver_20261208.06_p0",
					"hl" => "en-US",
					"gl" => "EN",
					"soc-app" => "140",
					"soc-platform" => "1",
					"soc-device" => "1",
					"_reqid" => $reqid,
					"rt" => "c"
				],
				http_build_query(
					[
						"f.req" => '[[["Fbv4je","[\"garturlreq\",[[\"en-US\",\"US\",[\"FINANCE_TOP_INDICES\",\"GENESIS_PUBLISHER_SECTION\",\"WEB_TEST_1_0_0\"],null,null,1,1,\"US:en\",null,-300,null,null,null,null,null,0,5,null,[' . $timestamp . ',752426000]],\"en-US\",\"US\",1,[3,4,5,9,17],1,0,\"' . $timestamp_offset . '\",0,0,null,0],\"' . $id . '\",' . $timestamp . ',\"' . $identifier . '\"]",null,"generic"]]]',
						"at" => "{$identifier}:{$timestamp}"
					]
				)
			);
		
		$json =
			json_decode(
				$this->fuckhtml
				->extract_json(
					preg_replace(
						'/^\)]}\'/',
						"",
						$this->fuckhtml
						->getTextContent(
							$html
						)
					)
				),
				true
			);
		
		if(!isset($json[0][2])){
			
			throw new Exception("Failed to extract link object");
		}
		
		$json = json_decode($json[0][2], true);
		
		if(
			!isset($json[1]) ||
			preg_match(
				'/^https?:\/\//',
				$json[1]
			) === 0
		){
			
			throw new Exception("Returned link is invalid: {$json[1]}");
		}
		
		return $json[1];
	}
}
