<?php
/**
 * Klik je op deze map (bijv. via http://localhost/), dan opent de website.
 * De website zelf staat in src/public; het CMS in src/public/cms.
 */
header('Location: src/public/', true, 302);
exit;
