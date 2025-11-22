<?php
session_start();

function set_flash($key, $msg) {
  $_SESSION['flash'][$key] = $msg;
}

function get_flash($key) {
  if (isset($_SESSION['flash'][$key])) {
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
  }
  return null;
}
