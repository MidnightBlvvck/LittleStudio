</main>

<footer>
    <div class="container footer-grid">
        <div class="footer-about">
            <a class="footer-logo" href="/littlestudio/index.php">Little Studio</a>
            <p>Small, cozy workshops in cafés around Sulaimani and Erbil. Make something with your hands, with a drink on the table.</p>
        </div>

        <div>
            <h4>Explore</h4>
            <a href="/littlestudio/workshops.php">All workshops</a>
            <a href="/littlestudio/workshops.php?city=Sulaimani">Workshops in Sulaimani</a>
            <a href="/littlestudio/workshops.php?city=Erbil">Workshops in Erbil</a>
            <a href="/littlestudio/gallery.php">Gallery</a>
        </div>

        <div>
            <h4>Your account</h4>
            <?php if (isset($_SESSION['user_id'])) { ?>
                <a href="/littlestudio/my-bookings.php">My bookings</a>
                <a href="/littlestudio/logout.php">Log out</a>
            <?php } else { ?>
                <a href="/littlestudio/login.php">Log in</a>
                <a href="/littlestudio/register.php">Register</a>
                <a href="/littlestudio/register.php">Host a workshop</a>
            <?php } ?>
        </div>

        <div>
            <h4>Contact</h4>
            <p>hello@littlestudio.test</p>
            <p>0750 000 0000</p>
            <p>Instagram: @littlestudio</p>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?= e(date('Y')) ?> Little Studio</p>
        <p>University project, the cafés and workshops are sample data.</p>
    </div>
</footer>

</body>
</html>
