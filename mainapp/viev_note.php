<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: ../register.php");
    exit;
}
require_once __DIR__ . '/../notes/functions/note_security.php';
require_once __DIR__ . '/../db.php';
$pdo = getPDO();
$noteId = $_GET['note_id'] ?? null;
if ($noteId) {
    $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $noteId, ':uid' => $_SESSION['user_id']]);
    $note = $stmt->fetch();
} else {
    // Fallback: fetch first note for user
    $stmt = $pdo->prepare('SELECT * FROM notes WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => $_SESSION['user_id']]);
    $note = $stmt->fetch();
}
if (!$note) {
    $note = ['title' => 'No note found', 'icon' => '❓', 'updated' => '', 'blocks' => []];
}
?>


<!DOCTYPE html>
<html>

<head>

<title>
<?=$note['title']?>
</title>


<style>


*{
box-sizing:border-box;
}


body{

margin:0;
font-family:
Inter,
Arial,
sans-serif;

background:#fafafa;
color:#202020;

transition:.3s;

}



.dark{

background:#111;
color:#eee;

}



.topbar{

height:60px;

border-bottom:1px solid #ddd;

display:flex;

align-items:center;

justify-content:space-between;

padding:0 30px;

position:sticky;

top:0;

background:inherit;

backdrop-filter:blur(10px);

z-index:10;

}



.logo{

font-size:20px;
font-weight:700;

}



.actions button{


border:none;

background:#eee;

padding:8px 12px;

border-radius:8px;

cursor:pointer;

margin-left:5px;

}



.dark button{

background:#222;
color:white;

}



.page{


max-width:850px;

margin:60px auto;

padding:20px;

}



.title{


font-size:48px;

font-weight:800;

outline:none;

}



.meta{


color:#888;

margin-top:10px;

font-size:14px;

}



.block{


padding:12px;

margin:12px 0;

border-radius:10px;

position:relative;

transition:.2s;

}



.block:hover{


background:rgba(0,0,0,.04);

}



.dark .block:hover{

background:#1d1d1d;

}



.heading{


font-size:32px;

font-weight:800;

}



.paragraph{


font-size:18px;

line-height:1.7;

}



.quote{


border-left:4px solid #888;

padding-left:20px;

font-style:italic;

}



.code{


background:#161616;

color:#ddd;

padding:20px;

border-radius:12px;

font-family:monospace;

}



.check{


display:flex;

gap:10px;

}



.tools{


position:absolute;

right:5px;

top:-20px;

opacity:0;

transition:.2s;

}



.block:hover .tools{

opacity:1;

}



.tools span{


background:#222;

color:white;

padding:5px 8px;

border-radius:6px;

cursor:pointer;

font-size:12px;

}



.comments{


margin-top:80px;

border-top:1px solid #ddd;

padding-top:30px;

}



.comment{


background:#f1f1f1;

padding:15px;

border-radius:12px;

margin-top:10px;

}



.dark .comment{

background:#1c1c1c;

}



.floating{


position:fixed;

bottom:30px;

right:30px;

background:#111;

color:white;

padding:15px 20px;

border-radius:50px;

cursor:pointer;

display:none;

}



</style>


</head>


<body>



<div class="topbar">


<div class="logo">

<?=$note['icon']?> <?=$note['title']?>

</div>



<div class="actions">


<button onclick="toggleDark()">
🌙
</button>


<button onclick="share()">
Share
</button>


<button onclick="history()">
History
</button>


</div>


</div>





<div class="page">



<div class="title">

<?=$note['title']?>


</div>



<div class="meta">

Last edited <?=$note['updated']?>

</div>





<?php foreach($note['blocks'] as $block): ?>


<div
class="block"
data-id="<?=$block['id']?>"
>



<div class="tools">

<span onclick="commentBlock(
<?=$block['id']?>
)">
💬
</span>


<span onclick="copyBlock(
<?=$block['id']?>
)">
📋
</span>


</div>





<?php


switch($block['type']){


case "heading":

echo "<div class='heading'>".
clean_rich_text($block['content'])
."</div>";

break;



case "paragraph":

echo "<div class='paragraph'>".
clean_rich_text($block['content'])
."</div>";

break;



case "quote":

echo "<div class='quote'>".
clean_rich_text($block['content'])
."</div>";

break;



case "code":

echo "<pre class='code'>".
htmlspecialchars($block['content'])
."</pre>";

break;



case "check":

echo "

<div class='check'>

<input type='checkbox' "
.
($block['done']?"checked":"")
.
">

<span>"
.clean_rich_text($block['content']).
"</span>

</div>

";

break;


}



?>



</div>


<?php endforeach; ?>





<div class="comments">


<h2>
Comments
</h2>



<div class="comment">

👤 Alex:
<br>
This block is interesting!

</div>


<div class="comment">

👤 You:
<br>
Looks clean.

</div>


</div>



</div>




<div class="floating" id="power">




⚡ Advanced mode unlocked


</div>




<script>


let start=Date.now();



setTimeout(()=>{


document
.getElementById("power")
.style.display="block";


},30000);





function toggleDark(){

document.body.classList.toggle(
"dark"
);

}





function share(){

alert(
"Sharing system coming soon"
);

}




function history(){

alert(
"Version history"
);

}





function commentBlock(id){


let text=
prompt(
"Comment for block "+id
);


if(text){

alert(
"Saved comment: "+text
);

}


}





function copyBlock(id){


let block=
document.querySelector(
"[data-id='"+id+"']"
);


navigator.clipboard.writeText(
block.innerText
);


alert(
"Copied"
);


}




document.addEventListener(
"keydown",
(e)=>{


if(e.ctrlKey && e.key=="k"){

alert(
"Command menu"
);

}


});



</script>


</body>

</html>
