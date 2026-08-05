<?php
// index.php (Portfolio Welcome Page)
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Budget Tracker | Portfolio Demo</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}


  body {
    font-family: 'Inter', sans-serif;
    margin: 0;
    padding: 0;

    background: url('StudentBudget.avif') no-repeat center center fixed;
    background-size: cover;

    color: #333;

    animation: backgroundMove 20s ease-in-out infinite;
}


/* Moving background image */

@keyframes backgroundMove {

    0% {
        background-position: center center;
    }

    50% {
        background-position: center top;
    }

    100% {
        background-position: center center;
    }

}

.container {
    max-width: 900px;
    margin: 40px auto;
    background: rgba(255,255,255,0.95);
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
}

h1 {
    text-align: center;
    color: #1d4ed8;
    margin-bottom: 10px;
}

h2 {
    color: #1f2937;
    margin-top: 30px;
    border-bottom: 2px solid #e5e7eb;
    padding-bottom: 8px;
}

p {
    line-height: 1.7;
    font-size: 15px;
}

ul {
    line-height: 1.8;
}

button {

    display: block;
    margin: 30px auto 10px;

    background: #1d4ed8;
    color: white;

    border: none;
    padding: 14px 35px;

    font-size: 16px;
    font-weight: 600;

    border-radius: 8px;

    cursor: pointer;

    transition: 0.3s;
}

button:hover {

    background: #1e40af;

}


.footer {

    text-align: center;
    margin-top: 40px;
    color: #6b7280;
    font-size: 14px;

}


.badge {

    display: inline-block;
    background: #dbeafe;
    color: #1e40af;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    margin: 5px;

}


</style>

</head>


<body>


<div class="container">


<h1>Student Budget Tracker System</h1>


<div style="text-align:center;">

<span class="badge">PHP</span>
<span class="badge">MySQL</span>
<span class="badge">JavaScript</span>
<span class="badge">Business Information Systems</span>

</div>



<h2>Welcome</h2>

<p>
Welcome to the Student Budget Tracker portfolio demonstration.
This web application was developed to showcase practical Business Information Systems,
software development, database management, and system analysis skills using PHP, MySQL,
HTML, CSS, and JavaScript.
</p>



<h2>Project Overview</h2>

<p>
The Student Budget Tracker System is a financial management application designed to
help users monitor and manage personal finances. Users can record income and expenses,
create budgets, analyse spending patterns, and generate financial reports.
</p>

<p>
The system implements role-based access control with dedicated functionality for
Students, Staff, and Administrators, demonstrating user management, security concepts,
and database-driven application development.
</p>



<h2>Key Features</h2>

<p>
✔ Secure User Authentication<br>
✔ Role-Based Access Control (Student, Staff, Administrator)<br>
✔ Income and Expense Management<br>
✔ Budget Creation and Monitoring<br>
✔ Financial Reports and Spending Analytics<br>
✔ Notifications and Internal Messaging<br>
✔ User Management Features<br>
✔ Dark Mode Support<br>
✔ Responsive User Interface
</p>



<h2>Portfolio Demonstration</h2>

<p>
This application is available as a portfolio demonstration for recruiters,
employers, and reviewers to explore the implemented features and system design.
</p>

<p>
Demo accounts are provided on the login page, allowing visitors to experience the
system without creating an account. Some administrative functions have been restricted
to protect the demonstration database and ensure a consistent experience.
</p>



<h2>Technologies Used</h2>

<p>
<strong>Backend:</strong> PHP<br>
<strong>Database:</strong> MySQL / SQL<br>
<strong>Frontend:</strong> HTML5, CSS3, JavaScript<br>
<strong>Development Environment:</strong> XAMPP<br>
<strong>Tools:</strong> Visual Studio Code, GitHub
</p>



<h2>Skills Demonstrated</h2>

<p>
✔ System Analysis and Design<br>
✔ Database Design and Management<br>
✔ CRUD Operations<br>
✔ Authentication Implementation<br>
✔ Role-Based System Development<br>
✔ Business Process Automation<br>
✔ Web Application Development
</p>



<h2>Developer</h2>

<p>
<strong>Ravhura Thanzi</strong><br>
BCom Honours in Business Information Systems<br>
University of Venda
</p>



<h2>Frequently Asked Questions</h2>

<p>
<b>Q:</b> Can I test the application?<br>
<b>A:</b> Yes. Demo Student, Staff, and Administrator accounts are available on the login page.
</p>


<p>
<b>Q:</b> Can demo users permanently modify the system data?<br>
<b>A:</b> No. Certain actions are restricted to maintain the integrity of the portfolio demonstration environment.
</p>


<p>
<b>Q:</b> Is this a real application?<br>
<b>A:</b> Yes. This system was designed and developed as a practical portfolio project to demonstrate software development, database design, and Business Information Systems capabilities.
</p>



<h2>Get Started</h2>

<p>
Click the button below to access the login page and explore the Student Budget Tracker
using the available demonstration accounts.
</p>



<button onclick="window.location.href='Login.php'">
Proceed to Login
</button>



<div class="footer">

© <?php echo date("Y"); ?> Ravhura Thanzi | Student Budget Tracker Portfolio Demo

</div>


</div>


</body>

</html>