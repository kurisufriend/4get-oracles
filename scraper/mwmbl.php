<?php

class mwmbl{
	
	public function __construct(){
		
		include "lib/backend.php";
		$this->backend = new backend("mwmbl");
	}
	
	public function getfilters($page){
		
		return [];
	}
	
	private function get($proxy, $url, $get = []){
		
		$curlproc = curl_init();
		
		if($get !== []){
			$get = http_build_query($get);
			$url .= "?" . $get;
		}
		
		curl_setopt($curlproc, CURLOPT_URL, $url);
		
		// use http2
		curl_setopt($curlproc, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
		
		curl_setopt($curlproc, CURLOPT_ENCODING, ""); // default encoding
		curl_setopt($curlproc, CURLOPT_HTTPHEADER,
			["User-Agent: " . config::USER_AGENT,
			"Accept: */*",
			"Accept-Language: en-CA,en-US;q=0.9,en;q=0.8",
			"Accept-Encoding: gzip, deflate, br, zstd",
			"Referer: https://mwmbl.org/search",
			"DNT: 1",
			"Sec-GPC: 1",
			"Connection: keep-alive",
			"Sec-Fetch-Dest: empty",
			"Sec-Fetch-Mode: cors",
			"Sec-Fetch-Site: same-origin",
			"Priority: u=0"]
		);
		
		curl_setopt($curlproc, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curlproc, CURLOPT_SSL_VERIFYHOST, 2);
		curl_setopt($curlproc, CURLOPT_SSL_VERIFYPEER, true);
		curl_setopt($curlproc, CURLOPT_CONNECTTIMEOUT, 30);
		curl_setopt($curlproc, CURLOPT_TIMEOUT, 30);
		
		$this->backend->assign_proxy($curlproc, $proxy);
		
		$data = curl_exec($curlproc);
		
		if(curl_errno($curlproc)){
			
			throw new Exception(curl_error($curlproc));
		}
		
		curl_close($curlproc);
		return $data;
	}
	
	public function web($get){
		
		$search = $get["s"];
		if(strlen($search) === 0){
			
			throw new Exception("Search term is empty!");
		}
		
		try{
			$json = $this->get(
				$this->backend->get_ip(), // no next page!
				"https://mwmbl.org/search/__data.json",
				[
					"q" => $search,
					"x-sveltekit-invalidated" => "01"
				]
			);
		}catch(Exception $error){
			
			throw new Exception("Failed to fetch JSON");
		}
		
		$out = [
			"status" => "ok",
			"spelling" => [
				"type" => "no_correction",
				"using" => null,
				"correction" => null
			],
			"npt" => null,
			"answer" => [],
			"web" => [],
			"image" => [],
			"video" => [],
			"news" => [],
			"related" => []
		];
		
		$json = json_decode($json, true);
		
		if($json === null){
			
			throw new Exception("Failed to decode JSON");
		}
		
		if(!isset($json["nodes"])){
			
			throw new Exception("Mwmbl did not return a nodes object");
		}
		
		$target = null;
		
		foreach($json["nodes"] as $node){
			
			if(
				isset($node["type"]) &&
				$node["type"] == "data"
			){
				
				$target = &$node["data"];
				break;
			}
		}
		
		if($target === null){
			
			throw new Exception("Failed to find data node");
		}
		
		$global_pointers = $target[$target[0]["results"]];
		
		foreach($global_pointers as $g_pointer){
			
			$result_pointer = &$target[$g_pointer]; // url, title, extract, source, votes pointers
			
			// get url
			$url = $target[$result_pointer["url"]];
			
			// get title
			$title =
				$this->titledots(
					$this->decode_pointer($result_pointer, $target, "title")
				);
			
			// get description
			$description =
				$this->titledots(
					$this->decode_pointer($result_pointer, $target, "extract")
				);
			
			$out["web"][] = [
				"title" => $title,
				"description" => $description,
				"url" => $target[$result_pointer["url"]],
				"date" => null,
				"type" => "web",
				"thumb" => [
					"url" => null,
					"ratio" => null
				],
				"sublink" => [],
				"table" => []
			];
		}
		
		return $out;
	}
	
	private function decode_pointer(&$result_pointer, &$target, $nodename){
		
		$text = [];
		
		foreach($target[$result_pointer[$nodename]] as $desc_pointer){
			
			$text[] = $target[$target[$desc_pointer]["value"]];
		}
		
		return
			trim(
				implode("", $text)
			);
	}
	
	private function titledots($title){
		
		return rtrim($title, "…");
	}
}
