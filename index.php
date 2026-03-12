
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Our Services !</title>
    <link rel="stylesheet" href="style/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>
    <section id ="home" class="hero-section">
        <div class="hero-content">
            <h1 style="font-weight: bold; color: #000000ff; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">Welcome to Our Website</h1>
            <p style="font-weight: 600; color: #000000ff; font-size: 1.1em;">Here you know your energy consumption in your daily life.</p>
            <a href="#services" class="cta-button">Explore Services</a>
        </div>
</section>

    <section id="about" class="content-section about-section">
        <div class="container">
            <h2>About Us</h2>
            <p>At smart energy meter, we’re redefining how people interact with energy. Our smart energy meter empowers users with real-time insights into their electricity usage—right from their mobile phones. By displaying live current load and daily power consumption, we help households and businesses monitor, manage, and optimize their energy use with ease..</p>
        </div>
    </section>

    <section id="services" class="content-section services-section">
        <div class="container">
            <h2>Our Services</h2>
            <div class="services-grid">
                <div class="service-card">
                    <i class="fas fa-desktop icon"></i>
                    <h3>Live voltage reading</h3>
                    <p>Showing live voltage for avoiding power wasting.</p>
                 </div>
                <div class="service-card">
                    <i class="fas fa-chart-line icon"></i>
                    <h3>Live Current load</h3>
                    <p>Live current load monitoring prevents overloads, boosts efficiency, and ensures safe, reliable operation..</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-mobile-alt icon"></i>
                    <h3>Power consumption</h3>
                    <p>Knowing daily power consumption helps manage energy use, reduce costs, detect inefficiencies, and plan for future needs.</p>
                </div>
                
            </div>
        </div>
    </section>
<section id="contact" class="content-section contact-section">
        <div class="container">
            <h2>Contact Us</h2>
            <p>Get in touch with our team for any help.</p>
            <a href= "mailto: chayanDe2005@gmail.com" class="cta-button">Contact Us</a>
        </div>
    </section>

    <?php include 'footer.php'; ?>

</body>
</html>
<style>
    
