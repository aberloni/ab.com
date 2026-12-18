<?php

  /* full page per article : articles/pages/<id>.html = index.html + the article's social preview tags in <head>.
     served by .htaccess on /<id>. needs index.html and articles/<id>.html to be built first. */

  $shareSite = "https://www.andreberlemont.com/";

  /* (re)generate every article page and drop the ones without a valid .md, returns ["count"=>n, "updated"=>n] */
  function buildPages()
  {
    $ids = array_map(function($it){ return $it["file"]; }, getItems());
    $updated = 0;
    foreach($ids as $id) if(buildPage($id)) $updated++;

    foreach(glob(ROOT."articles/pages/*.html") as $f){
      if(!in_array(basename($f, ".html"), $ids, true)) unlink($f);
    }
    return ["count"=>count($ids), "updated"=>$updated];
  }

  /* (re)generate one article page, returns true if it changed */
  function buildPage($id)
  {
    global $shareSite;

    $dir = ROOT."articles/pages/";
    $out = $dir.$id.".html";
    $index = ROOT."index.html";
    $fragment = ROOT."articles/".$id.".html";

    $art = parseArticleFile(ROOT."editing/pages/".$id.".md");
    if(!is_array($art) || !is_file($index) || !is_file($fragment)){
      if(is_file($out)) unlink($out);
      return false;
    }

    $parts = explode('<div id="content">', file_get_contents($fragment), 2);
    $body  = isset($parts[1]) ? $parts[1] : "";

    $title = share_text($art["title"]);
    $desc  = share_firstSentence($body);
    $image = share_firstImage($body);

    $tags = [
      ["property", "og:type", "article"],
      ["property", "og:site_name", "André Berlemont"],
      ["property", "og:url", $shareSite.rawurlencode($id)],
      ["property", "og:title", $title],
      ["property", "og:description", $desc],
      ["property", "og:image", $image],
      ["name", "twitter:card", $image !== "" ? "summary_large_image" : "summary"],
    ];

    $meta = "";
    foreach($tags as $t){
      if($t[2] !== "") $meta .= '<meta '.$t[0].'="'.$t[1].'" content="'.share_esc($t[2]).'" />'.PHP_EOL;
    }

    $page = file_get_contents($index);
    if($title !== "") $page = share_replace('/<title>.*?<\/title>/s', '<title>'.share_esc($title).'</title>', $page);
    if($desc !== "")  $page = share_replace('/<meta name="Description"[^>]*>/', '<meta name="Description" content="'.share_esc($desc).'" />', $page);
    $page = share_replace('/<\/head>/', $meta.'</head>', $page);

    if(is_file($out) && file_get_contents($out) === $page) return false;
    if(!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($out, $page);
    return true;
  }

  function share_esc($s){ return htmlspecialchars($s, ENT_QUOTES, "UTF-8"); }

  function share_text($html){ return trim(html_entity_decode(strip_tags($html), ENT_QUOTES, "UTF-8")); }

  function share_replace($pattern, $by, $str){
    return preg_replace_callback($pattern, function() use ($by){ return $by; }, $str, 1);
  }

  /* first sentence of the text ; code, videos and bare urls are ignored,
     headings too unless they are written as a sentence (ends with . ! ? …) or there is nothing else */
  function share_firstSentence($html){
    $html = preg_replace('/<(pre|video|script|style|iframe)\b.*?<\/\1>/s', "\n", $html);
    $noHeadings = preg_replace_callback('/<(h[1-6])\b.*?<\/\1>/s', function($m){
      return preg_match('/[.!?…]["”»\s]*$/u', share_text($m[0])) ? $m[0] : "\n";
    }, $html);

    foreach([$noHeadings, $html] as $source){
      $source = preg_replace('/<br\b[^>]*>|<\/(p|li|div|h[1-6]|td|th|blockquote)>/', "\n", $source);
      foreach(explode("\n", $source) as $line){
        $line = share_text($line);
        if(!preg_match('/\pL/u', $line) || preg_match('/^(https?:\/\/|www\.)\S+$/', $line)) continue;

        if(preg_match('/^.+?[.!?…](?=\s|$)/u', $line, $m)) $line = $m[0];
        if(preg_match('/^.{200}./u', $line) && preg_match('/^.{1,199}(?=\s)/u', $line, $m)) $line = $m[0]."…";
        return $line;
      }
    }
    return "";
  }

  /* absolute url of the first usable image, "" if none */
  function share_firstImage($html){
    global $shareSite;
    $html = preg_replace('/<pre\b.*?<\/pre>/s', "", $html);
    preg_match_all('/<img\b[^>]*?\ssrc="([^"]+)"/', $html, $m);
    foreach($m[1] as $src){
      $src = html_entity_decode($src, ENT_QUOTES, "UTF-8");
      if(preg_match('/^https?:\/\//', $src)) return $src;

      $path = ltrim(rawurldecode($src), "/");
      if(!preg_match('/\.(jpe?g|png|gif|webp)$/i', $path) || !is_file(ROOT.$path)) continue;
      return $shareSite.implode("/", array_map("rawurlencode", explode("/", $path)));
    }
    return "";
  }
