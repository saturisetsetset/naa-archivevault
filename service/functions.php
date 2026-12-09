<?php
/**
 * NAA ArchiveVault by Faa
 * Single entry point of the service tier: every page does
 *     require_once __DIR__ . '/service/functions.php';
 * and gets the database connection plus all service modules.
 *
 *   database.php  connection (PDO / MySQL)
 *   helpers.php   e(), highlight(), image upload, pagination
 *   archive.php   koleksi_arsip queries and writes
 *   member.php    anggota registration
 *   loan.php      peminjaman
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/archive.php';
require_once __DIR__ . '/member.php';
require_once __DIR__ . '/loan.php';
