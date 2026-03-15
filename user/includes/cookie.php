<?php

if (!class_exists('CookiePopup')) {

class CookiePopup {

    public function shouldShow() {
        return (!isset($_SESSION['user']) && !isset($_COOKIE['user']) && !isset($_COOKIE['cookie_consent']));
    }

}

}


$cookieObj = new CookiePopup();

if ($cookieObj->shouldShow()):
?>

<style>
/* KEEP ALL YOUR CSS SAME */
.cookie-popup {
position: fixed;
bottom: 25px;
right: 25px;
width: 320px;
max-width: 90%;
background: #ffffff;
padding: 20px;
border-radius: 10px;
box-shadow: 0 6px 20px rgba(0,0,0,0.15);
font-family: Arial, sans-serif;
z-index: 9999;
animation: slideUp 0.4s ease;
}

.cookie-popup p {
margin: 0 0 15px 0;
font-size: 14px;
color: #333;
line-height: 1.5;
}

.cookie-buttons {
display: flex;
gap: 10px;
}

.cookie-btn {
flex: 1;
border: none;
padding: 8px 12px;
border-radius: 6px;
cursor: pointer;
font-size: 14px;
transition: 0.3s ease;
}

.cookie-btn.accept {
background: #ff9900;
color: white;
}

.cookie-btn.accept:hover {
background: #e68900;
}

.cookie-btn.reject {
background: #f1f1f1;
color: #333;
}

.cookie-btn.reject:hover {
background: #ddd;
}

@keyframes slideUp {
from { transform: translateY(30px); opacity: 0; }
to { transform: translateY(0); opacity: 1; }
}
</style>

<div id="cookiePopup" class="cookie-popup">

<p>This site uses cookies to improve your experience.</p>

<div class="cookie-buttons">
<button class="cookie-btn accept" onclick="setCookie('accepted')">Accept</button>
<button class="cookie-btn reject" onclick="setCookie('rejected')">Reject</button>
</div>

</div>

<script>

function setCookie(value){

document.cookie = "cookie_consent=" + value + ";path=/;max-age=" + (60*10);

fetch("set_consent.php?value="+value);

document.getElementById("cookiePopup").style.display = "none";
}

</script>

<?php endif; ?>
