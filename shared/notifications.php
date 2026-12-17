<?php
// Session already started in header.php
?>
<style>

/* =====================================
   NOTIFICATION DROPDOWN
===================================== */

.notification-wrapper{
    position:relative;
}


/* Badge */

.notification-count{

    position:absolute;

    top:-6px;
    right:-6px;

    width:18px;
    height:18px;

    background:#dc2626;

    color:white;

    font-size:11px;

    font-weight:700;

    border-radius:50%;

    display:flex;

    align-items:center;

    justify-content:center;

}


.notification-count.hidden{
    display:none;
}



/* Dropdown */

#notificationPopup{

    position:absolute;

    right:0;

    top:45px;

    width:330px;

    background:#ffffff;

    border-radius:12px;

    border:1px solid #e5e7eb;

    box-shadow:
    0 8px 25px rgba(0,0,0,.15);

    display:none;

    overflow:hidden;

    z-index:9999;

}


#notificationPopup.show{
    display:block;
}



/* Header */

.notification-popup-header{

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:12px 15px;

    border-bottom:1px solid #e5e7eb;

}


.notification-popup-header span{

    font-size:15px;

    font-weight:700;

}


.mark-all-btn{

    border:none;

    background:none;

    color:#166534;

    font-size:12px;

    cursor:pointer;

}



/* List */

.notification-list{

    max-height:350px;

    overflow-y:auto;

}


.notification-list::-webkit-scrollbar{

    width:5px;

}


.notification-list::-webkit-scrollbar-thumb{

    background:#d1d5db;

    border-radius:10px;

}



/* Item */

.notification-item{

    padding:12px 15px;

    border-bottom:1px solid #f1f5f9;

    cursor:pointer;

    transition:.2s;

}


.notification-item:hover{

    background:#f8fafc;

}



.notification-item.unread{

    background:#f0fdf4;

    border-left:4px solid #16a34a;

}



.notification-title{

    font-size:13px;

    font-weight:700;

    color:#111827;

    margin-bottom:4px;

}


.notification-message{

    font-size:12px;

    color:#6b7280;

    line-height:1.4;

}


.notification-date{

    margin-top:6px;

    font-size:11px;

    color:#9ca3af;

}


.empty-notification{

    padding:35px 15px;

    text-align:center;

    color:#9ca3af;

    font-size:13px;

}

</style>


<!-- =====================================
     NOTIFICATION DROPDOWN
===================================== -->


<div class="notification-wrapper">


<button class="header-icon" id="notificationButton">

    <i class="fa-solid fa-bell"></i>

    <span 
    class="notification-count"
    id="notificationCount">

    0

    </span>

</button>



<div id="notificationPopup">


    <div class="notification-popup-header">

        <span>
            Notifications
        </span>


        <button 
        class="mark-all-btn"
        onclick="markAllRead()">

            Mark all read

        </button>


    </div>



    <div 
    class="notification-list"
    id="notificationList">

    </div>


</div>


</div>



<script>


const notificationAPI = "../api/notifications.php";



/* =====================================
   OPEN / CLOSE
===================================== */


document
.getElementById("notificationButton")
.addEventListener("click",function(e){


    e.stopPropagation();


    document
    .getElementById("notificationPopup")
    .classList.toggle("show");


    loadNotifications();


});



document.addEventListener("click",function(){


    document
    .getElementById("notificationPopup")
    .classList.remove("show");


});





/* =====================================
   LOAD LIST
===================================== */


function loadNotifications(){


fetch(
notificationAPI + "?action=list"
)


.then(response=>response.json())


.then(result=>{


let list =
document.getElementById("notificationList");



list.innerHTML="";



if(!result.notifications || result.notifications.length===0){

list.innerHTML=`

<div class="empty-notification">

<i class="fa-solid fa-bell-slash"></i>

<br>

No notifications

</div>

`;

return;


}



result.notifications.forEach(notification=>{

let unread =
notification.is_read == 0
?
"unread"
:
"";



list.innerHTML += `


<div 
class="notification-item ${unread}"

onclick="readNotification(${notification.notification_id})">


<div class="notification-title">

${notification.title}

</div>



<div class="notification-message">

${notification.message}

</div>



<div class="notification-date">

${notification.created_at}

</div>


</div>


`;


});


})

.catch(error=>{

console.error(
"Notification Error:",
error
);

});


}






/* =====================================
   READ ONE
===================================== */


function readNotification(id){


let formData = new FormData();


formData.append(
"notification_id",
id
);



fetch(
notificationAPI + "?action=read",
{

method:"POST",

body:formData

}

)


.then(response=>response.json())


.then(()=>{


loadNotifications();

loadNotificationCount();


})

.catch(error=>{

console.error(
"Read Notification Error:",
error
);

});


}






/* =====================================
   READ ALL
===================================== */


function markAllRead(){


fetch(
notificationAPI + "?action=read_all"
)


.then(response=>response.json())


.then(()=>{


loadNotifications();

loadNotificationCount();


})


.catch(error=>{

console.error(
"Mark All Error:",
error
);

});


}






/* =====================================
   COUNT
===================================== */


function loadNotificationCount(){


fetch(
notificationAPI + "?action=count"
)


.then(response=>response.json())


.then(result=>{


let badge =
document.getElementById(
"notificationCount"
);



if(result.count > 0){


badge.innerHTML=result.count;


badge.classList.remove("hidden");


}

else{


badge.classList.add("hidden");


}


})


.catch(error=>{


console.error(
"Count Error:",
error
);


});


}




loadNotificationCount();


</script>