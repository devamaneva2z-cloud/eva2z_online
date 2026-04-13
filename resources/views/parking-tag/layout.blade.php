<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>@yield('title','Eva2z SOS')</title>
<meta name="csrf-token" content="{{ csrf_token() }}">

<style>

/* Reset */

*{
margin:0;
padding:0;
box-sizing:border-box;
}

/* Body */

body{

font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
background:#f5f6f8;
color:#333;

}

/* Header */

.header{

width:100%;
background: linear-gradient(135deg, #0a2a1f 0%, #075e54 100%);
padding:0 20px;
height:58px;
border-bottom:none;
display:flex;
align-items:center;
justify-content:center;
position:sticky;
top:0;
z-index:10;
box-shadow:0 2px 12px rgba(0,0,0,0.18);

}

.header-logo{

height:30px;
object-fit:contain;

}

/* Page Wrapper */

.page{

min-height:100vh;
display:flex;
justify-content:center;
align-items:flex-start;
padding:30px 15px;

}

/* Main Card Container */

.container{

width:100%;
max-width:420px;

}

/* Title */

.title{

font-size:22px;
font-weight:600;
margin-bottom:6px;

}

/* Subtitle */

.subtitle{

font-size:14px;
color:#6b7280;
margin-bottom:20px;

}

/* Input */

.input{

width:100%;
padding:14px;
border-radius:10px;
border:1px solid #ddd;
font-size:15px;
outline:none;

}

/* Textarea */

textarea.input{

resize:none;

}

/* Button */

.btn{

width:100%;
padding:14px;
border:none;
border-radius:10px;
font-size:16px;
font-weight:500;
cursor:pointer;

}

/* Orange Button */

.btn-orange{

background:#ff5a00;
color:white;

}

/* Blue Button */

.btn-blue{

background:#3b82f6;
color:white;

}

/* Warning / Info Box */

.info-box{

background:#f1f5f9;
padding:14px;
border-radius:10px;
display:flex;
gap:10px;
margin-top:15px;

}

/* Reason Grid */

.grid{

display:grid;
grid-template-columns:1fr 1fr;
gap:15px;
margin-top:20px;

}

/* Reason Card */

.reason{

background:white;
border:1px solid #eee;
padding:16px;
border-radius:12px;
cursor:pointer;
transition:0.2s;

}

.reason:hover{

border-color:#3b82f6;

}

/* Footer text */

.footer{

text-align:center;
font-size:12px;
color:#888;
margin-top:10px;

}

/* Icon circle */

.icon-circle{

width:110px;
height:110px;
background:#fde7db;
border-radius:50%;
display:flex;
align-items:center;
justify-content:center;
margin:auto;

}

.icon-box{

background:white;
padding:18px;
border-radius:16px;
font-size:30px;

}

/* Responsive */

@media(max-width:480px){

.title{

font-size:20px;

}

.container{

max-width:100%;

}

}

</style>

</head>


<body>

<!-- Header -->



<!-- Page -->

<div class="page">

<div class="container">

@yield('content')

</div>

</div>

</body>

</html>