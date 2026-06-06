<?php
// src/views/logout.php

// Destroy the session
session_unset();
session_destroy();

// Redirect to home
header("Location: /");
exit;
