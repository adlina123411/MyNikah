<!DOCTYPE html>
<html>
<head>
    <title>MyNikah Navigator</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .logo-header{
    width:100%;
    background:white;
    padding:15px 0;
    display:flex;
    justify-content:center;
    align-items:center;
    box-shadow:0 4px 15px rgba(0,0,0,0.05);
    margin-bottom:30px;
}

.site-logo{
    width:280px;
    height:auto;
    display:block;
}

.logo-title{
    display:none;
}

.logout-btn{
    background:#8b1e4d;
    color:white;
    padding:10px 22px;
    border-radius:25px;
    text-decoration:none;
    font-weight:bold;
    position:absolute;
    right:40px;
    top:30px;
}

.header{
    position:relative;
}

.logout-btn:hover{
    background:#6f173d;
    color:white;
}
    </style>
</head>

<body>

    <div class="logo-header">
        <img src="images/MyNikahLogo.png" alt="Logo" class="site-logo">
        <h1 class="logo-title">MyNikah Navigator</h1>
        <?php if (!isset($hideLogout)) : ?>
        <a href="logout.php" class="logout-btn">Logout</a>
        <?php endif; ?>
    </div>
