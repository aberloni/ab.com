//website palette colors
var colors = [
  //["fff", "000", "555", "AAA", "555", "777", "111"]
  ["ff0", "121212", "5a5a5a", "a1a1a1", "555", "777", "111"]
  //["040a19", "1b543d", "7d8c35", "c7a734", "fab95b", "de7f50"]
  //["0f141f", "46594B", "A6977C", "D9B384", "734F30", "532e25"]
];

/* a media (img/video) failed to load : replace it with a red box showing its name */
function mediaFail(el){
  if(el.dataset && el.dataset.failed) return;
  var src = el.getAttribute("src");
  if(!src){
    var s = el.querySelector && el.querySelector("source");
    src = (s && s.getAttribute("src")) || el.getAttribute("data-media") || el.getAttribute("alt") || "media";
  }
  var box = document.createElement("div");
  box.className = "media-failed";
  box.dataset.failed = "1";
  box.textContent = src.split("/").pop();
  if(el.parentNode) el.parentNode.replaceChild(box, el);
}

$(function(){

  setup_search();

  //set website color (random)
  setPalette();

  //remove article from screen
  hideOverlay(0);

  setup__interactivity();

  //default view : only articles from the last 6 months
  applyDefaultView();

  //watermark stamps : last code modification (bump.ps1) + last content build (builder/phanes)
  var $stamps = $("#watermark-version").empty();
  $.each({"code":"version.md", "content":"articles/build.md"}, function(label, url){
    var $line = $("<div></div>").appendTo($stamps);
    $.ajax({url:url, dataType:"text", cache:false}).done(function(stamp){ $line.text(label+" "+stamp.trim()); });
  });

  //local dev only : quick links to the builder + editor + live site
  if(/^(localhost|127\.0\.0\.1)$/.test(location.hostname)){
    $('<a id="build-link" href="publishing/builder.php">build</a>').appendTo("body");
    $('<a id="edit-link" href="editing/phanes.php">phanes</a>').appendTo("body");
    $('<a id="online-link" href="https://www.andreberlemont.com" target="_blank">online</a>').appendTo("body");
    $('<a id="ovh-link" href="https://manager.eu.ovhcloud.com/#/web/hosting/andreberlemont.com/multisite" target="_blank">OVH</a>').appendTo("body");
  }

  display_article();

  $("#search").select();
});

function display_article(){
  var seg = getFileDateFromUrl();
  // date article (YYYY-MM-DD[_N]) or fixed page slug (ex: "about") — server only routes real ones here
  if(!/^\d{4}-\d{2}-\d{2}(_\d+)?$/.test(seg) && !/^[a-z][a-z0-9_-]*$/.test(seg)) return;
  if(seg === "index.html") return;

  var path = "articles/"+seg+".html";

  $.get(path,function(data){
    $("#overlay").html(data);
    openOverlay();
  }).fail(function(){
    console.error("article not found: "+path);
  });
}

function setup_search(){
  var defaultVal = $("#search").val();
  var input = $("#search");

  //console.log("default ? "+defaultVal);

  $("#search").focus(function(){
    //console.log("focus");
    if(input.val() == defaultVal) input.val("");
  }).blur(function(){
    //console.log("blur");
    if(input.val().length == 0) input.val(defaultVal);
  });

  $("#search").bind("change paste keyup", function(){
    filterArticles($(this).val(), input.val().length == 0 || input.val() == defaultVal);
  });

  $("#time-travel").click(function(){
    var $b = $(this);
    if($b.hasClass("active")){
      applyDefaultView();
    }else{
      $b.addClass("active");
      $("#sommaire").addClass("show-years");
      clearSubcatFilter();
      $(".article-line").show();
      $b.hide();
    }
  });

	$('input').bind('keydown', function(e) {
    if (e.which == 13 || e.keyCode == 13) {
      e.preventDefault();
      var first = $(".article-line").filter(":visible").first();
      if(first.length) window.location.replace(first.attr("href"));
    }
  });

  //start typing anywhere : grab the search box
  $(document).on("keydown", function(e){
    if(e.ctrlKey || e.metaKey || e.altKey) return;
    if(!e.key || !/^[\wÀ-ÿ]$/.test(e.key)) return;
    var t = (e.target.tagName || "").toUpperCase();
    if(t === "INPUT" || t === "TEXTAREA" || e.target.isContentEditable) return;
    if($("#overlay").is(":visible")) return;
    $("#search").focus();
  });

}

/* default view : hide anything older than 6 months (still searchable) */
function applyDefaultView(){
  clearSubcatFilter();
  $("#time-travel").removeClass("active").show();
  $("#sommaire").removeClass("show-years");

  var d = new Date();
  d.setMonth(d.getMonth() - 6);
  var cutoff = d.toISOString().substring(0, 10);

  $(".article-line").each(function(){
    var href = $(this).attr("href");
    if(!href) return; // skip non-article rows (e.g. #time-travel)
    if(href.substring(0, 10) >= cutoff) $(this).show();
    else $(this).hide();
  });
}

function filterArticles(val, reset){
  clearSubcatFilter();

  if(reset){
    applyDefaultView();
    return;
  }

  //searching : full archive, no year separators
  $("#sommaire").removeClass("show-years");

  val = val.toLowerCase();

  $(".article-line").each(function(){
    var t = $(this);
    var content = t.text().toLowerCase();

    if(content.indexOf(val) > -1) t.show();
    else t.hide();
  });
}

function getFileDateFromUrl(){
  var path = location.pathname.replace(/\/+$/, ""); // drop trailing slash(es)
  return path.split("/").pop();                     // last segment, no query/hash
}

function setup__interactivity(){

  //remove article overlay
  $("#overlay-click").click(function(e){
    hideOverlay(100);
  });
  
  //click a subcat badge : hide every article line with a different subcat, click again to reset
  $(".subcat").click(function(e){
    e.preventDefault();
    e.stopPropagation();

    var $this = $(this);
    var subcat = $this.attr("data-subcat");

    if($this.hasClass("subcat-active")){
      clearSubcatFilter();
      return;
    }

    clearSubcatFilter();
    $this.addClass("subcat-active");

    $(".article-line").each(function(){
      var line = $(this);
      if(line.find(".subcat").attr("data-subcat") !== subcat){
        line.addClass("subcat-hidden");
      }
    });
  });

}

function clearSubcatFilter(){
  $(".subcat").removeClass("subcat-active");
  $(".article-line").removeClass("subcat-hidden");
}

function trim (myString)
{
  return myString.replace(/^\s+/g,'').replace(/\s+$/g,'')
}
 
function openParentCategory(){
  var date = $("#overlay").attr("rel");
  date = trim(date);
  if(date.length <= 0)  return;
  
  //ouvrir le menu de l'article selectionné
  var articles = $(".cat-line-article"); // gather all article LINKS
  var current = null;
  for(i = 0; i < articles.length; i++){
    var jQueryObject = $(articles[i]);
    //console.log(jQueryObject.attr("href")+" == "+date);
    if(jQueryObject.attr("href") == date){
      current = jQueryObject;
    }
  }
  
  //si c'est un article, on ouvre son parent
  if(current != null){
    current.parent().parent().show(); //category > line wrapper > link wrapper
    current.addClass("category-item-selected");
  }
  
  //charger l'article de l'url
  updateOverlay(); // resize to fit article

  openOverlay();
  Shadowbox.init();
}

function openOverlay(){
  //hide the homepage while reading an article
  $("#all").hide();

  //back arrow next to the article title (#overlay is rebuilt by .html() each load)
  $("#overlay-back").remove();
  $('<button id="overlay-back" type="button" aria-label="back">←</button>')
    .click(function(){ hideOverlay(100); })
    .prependTo("#overlay");

  $("#overlay-bg").css("display", "block").addClass("fade-in");

  $("#overlay").css("display", "block").removeClass("article-in");
  void $("#overlay")[0].offsetWidth; // force reflow so the animation replays
  $("#overlay").addClass("article-in");

  $("#overlay-click").css("display", "block");
}

/* the backing layers (#overlay-bg / #overlay-click) are sized purely by CSS
   now (position:fixed). kept as a no-op because openParentCategory() calls it. */
function updateOverlay(){}

function hideOverlay(delay){
  $("#overlay-click").hide(delay);
  $("#overlay-bg").hide(delay).removeClass("fade-in");
  $("#overlay").hide(delay).removeClass("article-in");

  //restore the homepage
  $("#all").show();
  $("#overlay-back").hide();
}

function setPalette(){
  var rand = Math.floor(Math.random() * colors.length);
  var palette = colors[rand];
  //console.log(rand, colors, palette);
  $(document.body).css("background-color","#"+palette[0]);
  $(".category").each(function(index){
    var paletteId = $(this).attr("rel");
    var color = "#"+palette[paletteId];
    $(this).css("color",color);
    
    //set same color to all link children
    var id = "."+$(this).attr("id");
    $(id).css("color",color);
  });
}




function getInternetExplorerVersion()
// Returns the version of Internet Explorer or a -1
// (indicating the use of another browser).
{
  var rv = -1; // Return value assumes failure.
  if (navigator.appName == 'Microsoft Internet Explorer')
  {
    var ua = navigator.userAgent;
    var re  = new RegExp("MSIE ([0-9]{1,}[\.0-9]{0,})");
    if (re.exec(ua) != null)
      rv = parseFloat( RegExp.$1 );
  }
  return rv;
}
function checkVersion()
{
  var msg = "You're not using Internet Explorer.";
  var ver = getInternetExplorerVersion();

  if ( ver > -1 )
  {
    if ( ver >= 8.0 ) 
      msg = "You're using a recent copy of Internet Explorer."
    else
      msg = "You should upgrade your copy of Internet Explorer.";
  }
  alert( msg );
}