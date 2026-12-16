<?php

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    define("ROOT", dirname(__DIR__)."/");

    include("builder-api.php");

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Build</title>
<style>
  body{font-family:monospace;background:#111;color:#eee;padding:20px 30px;}
  h1{font-size:1.3em;border-bottom:1px solid #333;padding-bottom:6px;margin-top:30px;}
  .summary{background:#181818;border:1px solid #333;padding:12px 16px;margin:10px 0;}
  .summary b{color:#8cf;}
  table{border-collapse:collapse;width:100%;margin-top:10px;}
  td,th{border:1px solid #333;padding:4px 10px;text-align:left;}
  .created{color:#7d7;}
  .updated{color:#dc7;}
  .error{color:#f66;}
  .muted{color:#777;}
  #home-link{position:fixed;left:0;bottom:0;padding:8px 12px;background:#181818;border:1px solid #333;color:#8cf;text-decoration:none;font-size:0.85em;}
  #home-link:hover{color:#fff;}
</style>
</head>
<body>

<a id="home-link" href="/">← homepage</a>

<?php
    $indexResult = generateIndex();
    echo '<h1>index.html</h1>';
    echo '<div class="summary">'.$indexResult["count"]." articles — index.html : ".$indexResult["status"].'</div>';

    generateArticles();

    stampBuild();
    echo '<h1>Versions</h1>';
    echo '<div class="summary">code <b>'.htmlspecialchars(readStamp("version.md")).'</b> — content <b>'.htmlspecialchars(readStamp("articles/build.md")).'</b></div>';
?>

</body>
</html>

<?php

    /// generate all html files based on md contents, skipping articles whose output hasn't changed
    /// (uses the same buildArticle() as phanes.php's individual "Update" button)
    function generateArticles()
    {
        $hidden = hiddenCategory();

        // articles whose header is not properly set : skip generation + drop any stale html
        $invalid = getInvalidHeaders();
        $removed = [];
        foreach($invalid as $file => $reason){
            $html = ROOT."articles/".$file.".html";
            if(file_exists($html)){ unlink($html); $removed[] = $file; }
        }

        // every valid .md is built ; hidden-category ones (ex: "about") are built too but reported apart
        $all = getItems();
        $items  = array_values(array_filter($all, function($it) use ($hidden){ return $it["cat"] !== $hidden; }));
        $hiddenItems = array_values(array_filter($all, function($it) use ($hidden){ return $it["cat"] === $hidden; }));

        $created = [];
        $updated = [];
        $unchangedCount = 0;

        foreach(array_merge($items, $hiddenItems) as $article)
        {
            $status = buildArticle($article["file"]);

            if($status === "created") $created[] = $article["file"];
            else if($status === "updated") $updated[] = $article["file"];
            else $unchangedCount++;
        }

        echo '<h1>Articles</h1>';
        echo '<div class="summary">';
        echo count($items)." articles valides — ";
        echo "<b>".count($created)."</b> créés, ";
        echo "<b>".count($updated)."</b> mis à jour, ";
        echo "<span class='muted'>".$unchangedCount." inchangés (ignorés)</span>";
        if(count($removed) > 0) echo " — <span class='error'>".count($removed)." html supprimés (header invalide)</span>";
        echo '</div>';

        // full pages (index.html + social preview tags), once every article is built
        $pages = buildPages();
        echo '<div class="summary">articles/pages/ : '.$pages["count"].' pages, <b>'.$pages["updated"].'</b> créées ou mises à jour</div>';

        if(count($hiddenItems) > 0){
            $names = array_map(function($it){ return $it["file"]; }, $hiddenItems);
            echo '<div class="summary">pages "'.htmlspecialchars($hidden).'" (hors sommaire) : <b>'.htmlspecialchars(implode(", ", $names)).'</b></div>';
        }

        if(count($created) > 0 || count($updated) > 0){
            echo '<table><tr><th>Fichier</th><th>Statut</th></tr>';
            foreach($created as $date) echo '<tr><td>'.htmlspecialchars($date).'</td><td class="created">créé</td></tr>';
            foreach($updated as $date) echo '<tr><td>'.htmlspecialchars($date).'</td><td class="updated">mis à jour</td></tr>';
            echo '</table>';
        }

        // HEADER TO FIX

        echo '<h1>Headers à corriger ('.count($invalid).')</h1>';
        if(count($invalid) === 0){
            echo '<div class="summary">tous les headers sont valides</div>';
        }else{
            echo '<table><tr><th>Fichier</th><th>Problème</th></tr>';
            foreach($invalid as $file => $reason){
                echo '<tr><td>'.htmlspecialchars($file).'</td><td class="error">'.htmlspecialchars($reason).'</td></tr>';
            }
            echo '</table>';
        }

        // STATS + RSS

        echo '<h1>Stats & RSS</h1>';
        refreshAggregates();
        echo '<div class="summary">stats/data_year.js, data_month.js et rss.xml régénérés</div>';
    }


?>
