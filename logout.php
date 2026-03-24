<?php
require_once 'config.php';

logout_user();
redirect_with_message('login.php', 'You have been logged out.');
