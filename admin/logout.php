<?php
require_once __DIR__ . '/../includes/functions.php';
proses_logout();
session_start();
flash('sukses', 'Anda telah keluar.');
redirect('admin/login.php');
