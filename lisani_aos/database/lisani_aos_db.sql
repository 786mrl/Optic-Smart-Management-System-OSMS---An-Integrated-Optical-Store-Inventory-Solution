-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 12:04 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lisani_aos_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` int(10) UNSIGNED NOT NULL,
  `activity_name` varchar(150) NOT NULL,
  `cashflow` enum('inflow','outflow','in-out') NOT NULL,
  `relative_path` varchar(255) NOT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `activity_name`, `cashflow`, `relative_path`, `created_by`, `created_at`) VALUES
(1, 'SAYYER', 'in-out', 'input/2026/dates/001/', 1, '2026-11-16 17:09:01'),
(2, 'SUKKARI LISANI', 'in-out', 'input/2026/dates/002/', 1, '2026-11-26 17:14:37'),
(3, 'MAZAFATI HUMAIRA', 'in-out', 'input/2026/dates/003/', 1, '2026-12-09 18:05:17');

-- --------------------------------------------------------

--
-- Table structure for table `archived_documents`
--

CREATE TABLE `archived_documents` (
  `id` int(11) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `document_date` date NOT NULL,
  `activity_title` varchar(255) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `stored_filename` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `archived_documents`
--

INSERT INTO `archived_documents` (`id`, `document_name`, `document_date`, `activity_title`, `original_filename`, `stored_filename`, `file_path`, `file_size`, `uploaded_by`, `created_at`) VALUES
(1, 'invoice - olive oil', '2026-07-20', 'olive oil', 'DOC-20260721-WA0016..pdf', 'invoice_-_olive_oil.pdf', 'company_activity/2026/07/olive_oil/archived_documents/invoice_-_olive_oil.pdf', 148247, 1, '2026-11-24 11:08:32'),
(2, 'humaira projection', '2026-10-06', 'dates', 'Business Projection - Humaira Kurma Anggur.docx', 'humaira_projection.docx', 'company_activity/2026/10/dates/archived_documents/humaira_projection.docx', 225451, 1, '2026-11-24 11:45:31'),
(3, 'invoice toko tayyiba sayyer', '2026-10-09', 'dates', 'Invoice Toko Tayyiba 09 Okt 2026.docx', 'invoice_toko_tayyiba_sayyer.docx', 'company_activity/2026/10/dates/archived_documents/invoice_toko_tayyiba_sayyer.docx', 277278, 1, '2026-11-24 12:08:34'),
(4, 'laporan pajak 2025', '2026-10-27', 'tax', 'attachments.zip', 'laporan_pajak_2025.zip', 'company_activity/2026/10/tax/archived_documents/laporan_pajak_2025.zip', 606013, 1, '2026-11-26 09:43:37'),
(5, 'design kurma mesir - nile valley', '2026-10-29', 'dates design', 'Nile valey.pdf', 'design_kurma_mesir_-_nile_valley.pdf', 'company_activity/2026/10/dates_design/archived_documents/design_kurma_mesir_-_nile_valley.pdf', 4208418, 1, '2026-11-26 09:47:44');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `booking_date` date NOT NULL,
  `status` enum('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_id`, `invoice_id`, `booking_date`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-10-09', 'active', 1, '2026-11-24 19:04:33', '2026-11-24 19:04:33');

-- --------------------------------------------------------

--
-- Table structure for table `booking_items`
--

CREATE TABLE `booking_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `logistic_id` int(10) UNSIGNED NOT NULL,
  `stock_source` enum('normal','defective') NOT NULL DEFAULT 'normal',
  `qty_booked` decimal(12,2) NOT NULL,
  `qty_released` decimal(12,2) NOT NULL DEFAULT 0.00,
  `price` decimal(15,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_items`
--

INSERT INTO `booking_items` (`id`, `booking_id`, `logistic_id`, `stock_source`, `qty_booked`, `qty_released`, `price`, `created_at`) VALUES
(1, 1, 1, 'normal', 2500.00, 0.00, 200000.00, '2026-11-24 19:04:33');

-- --------------------------------------------------------

--
-- Table structure for table `booking_item_releases`
--

CREATE TABLE `booking_item_releases` (
  `id` int(11) NOT NULL,
  `booking_item_id` int(11) NOT NULL,
  `movement_id` int(11) NOT NULL,
  `qty` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_documents`
--

CREATE TABLE `company_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `document_name` varchar(191) NOT NULL COMMENT 'Final name, pattern: [name]_[year]',
  `document_date` date NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `stored_filename` varchar(255) NOT NULL COMMENT 'Actual filename on disk',
  `file_path` varchar(255) NOT NULL COMMENT 'Relative path under storage/company/legal_document/',
  `file_ext` varchar(20) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_documents`
--

INSERT INTO `company_documents` (`id`, `document_name`, `document_date`, `original_filename`, `stored_filename`, `file_path`, `file_ext`, `file_size`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(1, 'company profiles_2026', '2026-08-18', 'Company Profile 2026.pptx', 'company_profiles_2026.pptx', 'company/legal_document/company_profiles_2026.pptx', 'pptx', 3339545, 1, '2026-11-24 18:03:53', '2026-11-24 18:03:53'),
(2, 'pernyataan keputusan rapat_2026', '2026-09-03', 'PKR.PT.LISANIALAFJAYA.pdf', 'pernyataan_keputusan_rapat_2026.pdf', 'company/legal_document/pernyataan_keputusan_rapat_2026.pdf', 'pdf', 4010952, 1, '2026-11-24 18:14:13', '2026-11-24 18:14:13'),
(4, 'kemenkum - persetujuan perubahan anggaran dasar_2026', '2026-09-03', 'cetak_sk_4026090312240633.pdf', 'kemenkum_-_persetujuan_perubahan_anggaran_dasar_2026.pdf', 'company/legal_document/kemenkum_-_persetujuan_perubahan_anggaran_dasar_2026.pdf', 'pdf', 329485, 1, '2026-11-24 18:20:38', '2026-11-24 18:20:38'),
(5, 'kemenkum - penerimaan perubahan data_2026', '2026-09-03', 'cetak_sp_4026090312240633.pdf', 'kemenkum_-_penerimaan_perubahan_data_2026.pdf', 'company/legal_document/kemenkum_-_penerimaan_perubahan_data_2026.pdf', 'pdf', 46817, 1, '2026-11-24 18:22:17', '2026-11-24 18:22:17'),
(6, 'data lengkap perusahaan_2026', '2026-09-03', 'detail.PT.LISANIALAFJAYA.pdf', 'data_lengkap_perusahaan_2026.pdf', 'company/legal_document/data_lengkap_perusahaan_2026.pdf', 'pdf', 369103, 1, '2026-11-24 18:33:34', '2026-11-24 18:33:34'),
(7, 'PERNYATAAN KEPUTUSAN SIRKULER PARA PEMEGANG SAHAM_2026', '2026-10-29', 'PKRS.PTLISANIALAFJAYA.pdf', 'pernyataan_keputusan_sirkuler_para_pemegang_saham_2026.pdf', 'company/legal_document/pernyataan_keputusan_sirkuler_para_pemegang_saham_2026.pdf', 'pdf', 3820456, 1, '2026-11-26 18:00:28', '2026-11-26 18:00:28'),
(8, 'SP3 LAPORAN TAHUNAN TAHUN 2025_2026', '2026-10-30', 'LPT.PT.LISANIALAFJAYA.pdf', 'sp3_laporan_tahunan_tahun_2025_2026.pdf', 'company/legal_document/sp3_laporan_tahunan_tahun_2025_2026.pdf', 'pdf', 53666, 1, '2026-11-26 18:02:03', '2026-11-26 18:02:03');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `year` smallint(5) UNSIGNED NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `phone_number` varchar(30) NOT NULL,
  `total_inflow` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_outflow` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_price_adjustments` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `profit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `year`, `customer_name`, `phone_number`, `total_inflow`, `total_outflow`, `total_price_adjustments`, `total_paid`, `credit_balance`, `profit`, `created_at`) VALUES
(1, 2026, 'PAK ABDULLAH (TOKO TAYYIBA - SURAKARTA)', '+6282384141531', 0.00, 0.00, 0.00, 282000000.00, 0.00, 0.00, '2026-11-24 12:03:19');

-- --------------------------------------------------------

--
-- Table structure for table `customer_credit_applications`
--

CREATE TABLE `customer_credit_applications` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_payment_id` int(10) UNSIGNED NOT NULL,
  `credit_source_id` int(10) UNSIGNED NOT NULL,
  `amount_used` decimal(18,2) NOT NULL,
  `remaining_after_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_credit_refunds`
--

CREATE TABLE `customer_credit_refunds` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_refund_id` int(10) UNSIGNED NOT NULL,
  `credit_source_id` int(10) UNSIGNED NOT NULL,
  `amount_refunded` decimal(18,2) NOT NULL,
  `remaining_after_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_credit_sources`
--

CREATE TABLE `customer_credit_sources` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `source_bank` varchar(100) DEFAULT NULL,
  `source_account_number` varchar(100) DEFAULT NULL,
  `source_account_name` varchar(150) DEFAULT NULL,
  `amount` decimal(18,2) NOT NULL,
  `remaining_amount` decimal(18,2) NOT NULL,
  `origin_type` varchar(30) NOT NULL DEFAULT 'return',
  `origin_ref_invoice_id` int(10) UNSIGNED DEFAULT NULL,
  `origin_invoice_payment_id` int(10) UNSIGNED DEFAULT NULL,
  `created_date` date NOT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_item_prices`
--

CREATE TABLE `customer_item_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `logistic_id` int(10) UNSIGNED NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `price_date` date NOT NULL,
  `unit_label` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_item_prices`
--

INSERT INTO `customer_item_prices` (`id`, `customer_id`, `logistic_id`, `price`, `price_date`, `unit_label`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 200000.00, '2026-10-09', 'MASTER CARTON', '2026-11-24 12:03:53', '2026-11-24 12:03:53');

-- --------------------------------------------------------

--
-- Table structure for table `defective_stock_events`
--

CREATE TABLE `defective_stock_events` (
  `id` int(10) UNSIGNED NOT NULL,
  `logistic_id` int(10) UNSIGNED NOT NULL,
  `event_type` enum('repaired_to_normal','reference_price_set') NOT NULL,
  `qty` decimal(12,2) DEFAULT NULL,
  `old_price` decimal(15,2) DEFAULT NULL,
  `new_price` decimal(15,2) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `disbursement_additional_documents`
--

CREATE TABLE `disbursement_additional_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `document_path` varchar(500) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `disbursement_additional_documents`
--

INSERT INTO `disbursement_additional_documents` (`id`, `transaction_id`, `document_path`, `original_name`, `created_at`) VALUES
(1, 4, 'input/2026/dates/001/disbursement/do_for_container_20261120/do_for_container_1.jpg', 'WhatsApp Image 2026-11-20 at 12.16.58 PM.jpeg', '2026-11-26 18:44:40');

-- --------------------------------------------------------

--
-- Table structure for table `disbursement_bank_fees`
--

CREATE TABLE `disbursement_bank_fees` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `fee_amount` decimal(15,2) NOT NULL,
  `fee_currency` varchar(10) NOT NULL DEFAULT 'IDR',
  `fee_exchange_rate` decimal(18,6) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `disbursement_bank_fees`
--

INSERT INTO `disbursement_bank_fees` (`id`, `transaction_id`, `fee_amount`, `fee_currency`, `fee_exchange_rate`, `created_at`) VALUES
(1, 1, 5.00, 'USD', 17690.000000, '2026-11-19 09:56:55'),
(2, 3, 120.39, 'SAR', 4766.000000, '2026-11-26 10:35:54'),
(3, 4, 2500.00, 'IDR', NULL, '2026-11-26 11:44:40'),
(4, 7, 2500.00, 'IDR', NULL, '2026-11-26 11:57:49'),
(5, 9, 7.24, 'SAR', 4836.000000, '2026-12-09 05:55:21');

-- --------------------------------------------------------

--
-- Table structure for table `disbursement_categories`
--

CREATE TABLE `disbursement_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `disbursement_categories`
--

INSERT INTO `disbursement_categories` (`id`, `category_name`, `created_by`, `created_at`) VALUES
(1, 'PURCHASE PAYMENT', NULL, '2026-10-06 22:21:36'),
(2, 'CLEARANCE FEES', NULL, '2026-10-06 22:21:36'),
(3, 'OPERATIONAL EXPENSES', NULL, '2026-10-06 22:21:36'),
(4, 'STORAGE COST', 1, '2026-12-21 12:11:31');

-- --------------------------------------------------------

--
-- Table structure for table `edited_documents`
--

CREATE TABLE `edited_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `document_date` date NOT NULL,
  `activity_title` varchar(255) NOT NULL,
  `source_filename` varchar(255) NOT NULL,
  `signature_ids` varchar(255) DEFAULT NULL,
  `letterhead_ids` varchar(255) DEFAULT NULL,
  `page_count` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `stored_filename` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_ext` varchar(10) NOT NULL DEFAULT 'pdf',
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investors`
--

CREATE TABLE `investors` (
  `id` int(10) UNSIGNED NOT NULL,
  `investor_name` varchar(150) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investor_activity_allocations`
--

CREATE TABLE `investor_activity_allocations` (
  `id` int(10) UNSIGNED NOT NULL,
  `investor_id` int(10) UNSIGNED NOT NULL,
  `activity_id` int(10) UNSIGNED NOT NULL,
  `allocation_percent` decimal(9,6) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `investor_activity_settings`
--

CREATE TABLE `investor_activity_settings` (
  `activity_id` int(10) UNSIGNED NOT NULL,
  `profit_distribution_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `investor_deposits`
--

CREATE TABLE `investor_deposits` (
  `id` int(10) UNSIGNED NOT NULL,
  `investor_id` int(10) UNSIGNED NOT NULL,
  `deposit_date` date NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'IDR',
  `amount` decimal(18,2) NOT NULL,
  `exchange_rate` decimal(18,6) DEFAULT NULL,
  `final_amount_idr` decimal(18,2) NOT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investor_profit_payments`
--

CREATE TABLE `investor_profit_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `investor_id` int(10) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `amount_idr` decimal(18,2) NOT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `investor_support_expenses`
--

CREATE TABLE `investor_support_expenses` (
  `id` int(10) UNSIGNED NOT NULL,
  `investor_id` int(10) UNSIGNED NOT NULL,
  `expense_date` date NOT NULL,
  `category` enum('return_capital','aid','other') NOT NULL,
  `amount_idr` decimal(18,2) NOT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `invoice_number` varchar(60) NOT NULL,
  `sequence_number` smallint(5) UNSIGNED NOT NULL,
  `period_month` tinyint(3) UNSIGNED NOT NULL,
  `period_year` smallint(5) UNSIGNED NOT NULL,
  `status` enum('open','paid','cancelled') NOT NULL DEFAULT 'open',
  `total_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `customer_id`, `invoice_number`, `sequence_number`, `period_month`, `period_year`, `status`, `total_amount`, `paid_amount`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, '001/inv/laj-PATTS-1/X/2026', 1, 10, 2026, 'open', 500000000.00, 282000000.00, NULL, '2026-11-24 12:04:33', '2026-11-24 12:32:34');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_payments`
--

CREATE TABLE `invoice_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `source_bank` varchar(100) NOT NULL DEFAULT '',
  `source_account_name` varchar(150) NOT NULL DEFAULT '',
  `destination_bank` varchar(100) NOT NULL DEFAULT '',
  `destination_account_number` varchar(100) NOT NULL DEFAULT '',
  `destination_account_name` varchar(150) NOT NULL DEFAULT '',
  `notes` varchar(500) NOT NULL DEFAULT '',
  `proof_path` varchar(500) DEFAULT NULL,
  `proof_original_name` varchar(255) DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice_payments`
--

INSERT INTO `invoice_payments` (`id`, `invoice_id`, `customer_id`, `payment_date`, `amount`, `source_bank`, `source_account_name`, `destination_bank`, `destination_account_number`, `destination_account_name`, `notes`, `proof_path`, `proof_original_name`, `created_by`, `created_at`) VALUES
(1, 1, 1, '2026-10-24', 157000000.00, '', 'NADHIA AZMI', 'BSI', '7210 5797 82', 'LISANI ALAF JAYA', 'FIRST PAYMENT FOR INVOICE 001/INV/LAJ-PATTS-1/X/2026', 'selling/2026/pak abdullah toko tayyiba - surakarta/payments/001_inv_laj_PATTS_1_X_2026_20261024.jpg', 'WhatsApp Image 2026-10-24 at 3.05.38 PM.jpeg', 1, '2026-11-24 12:30:40'),
(2, 1, 1, '2026-10-24', 125000000.00, '', 'SUMBER KARYA ANUGERAH CV', 'BSI', '7210 5797 82', 'LISANI ALAF JAYA', 'SECOND PAYMENT FOR INVOICE 001/INV/LAJ-PATTS-1/X/2026', 'selling/2026/pak abdullah toko tayyiba - surakarta/payments/001_inv_laj_PATTS_1_X_2026_20261024_2.jpg', 'WhatsApp Image 2026-10-24 at 3.05.39 PM.jpeg', 1, '2026-11-24 12:32:34');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_refunds`
--

CREATE TABLE `invoice_refunds` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `refund_date` date NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `method` varchar(100) NOT NULL DEFAULT '',
  `source_bank` varchar(100) DEFAULT NULL,
  `source_account_number` varchar(60) DEFAULT NULL,
  `source_account_name` varchar(150) DEFAULT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `proof_path` varchar(500) DEFAULT NULL,
  `proof_original_name` varchar(255) DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `letterhead_library`
--

CREATE TABLE `letterhead_library` (
  `id` int(10) UNSIGNED NOT NULL,
  `letterhead_name` varchar(191) NOT NULL,
  `company_name` varchar(191) NOT NULL,
  `origin` varchar(191) NOT NULL,
  `is_main` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `header_original_filename` varchar(255) NOT NULL,
  `header_stored_filename` varchar(255) NOT NULL,
  `header_file_path` varchar(255) NOT NULL,
  `header_file_ext` varchar(20) NOT NULL,
  `header_file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `has_footer` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `footer_original_filename` varchar(255) DEFAULT NULL,
  `footer_stored_filename` varchar(255) DEFAULT NULL,
  `footer_file_path` varchar(255) DEFAULT NULL,
  `footer_file_ext` varchar(20) DEFAULT NULL,
  `footer_file_size` int(10) UNSIGNED DEFAULT NULL,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logistics`
--

CREATE TABLE `logistics` (
  `id` int(10) UNSIGNED NOT NULL,
  `activity_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `incoming_date` date DEFAULT NULL,
  `primary_qty` decimal(12,2) DEFAULT NULL,
  `primary_unit_label` varchar(100) DEFAULT NULL,
  `primary_unit_weight_kg` decimal(12,3) DEFAULT NULL,
  `remaining_primary_qty` decimal(12,2) DEFAULT NULL,
  `defective_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_taken_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `defective_taken_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `defective_reference_price` decimal(15,2) DEFAULT NULL,
  `secondary_unit_label` varchar(100) DEFAULT NULL,
  `secondary_unit_weight_kg` decimal(12,3) DEFAULT NULL,
  `secondary_ratio_per_primary` decimal(12,3) DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics`
--

INSERT INTO `logistics` (`id`, `activity_id`, `product_name`, `incoming_date`, `primary_qty`, `primary_unit_label`, `primary_unit_weight_kg`, `remaining_primary_qty`, `defective_qty`, `total_taken_qty`, `defective_taken_qty`, `defective_reference_price`, `secondary_unit_label`, `secondary_unit_weight_kg`, `secondary_ratio_per_primary`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'SAYYER', NULL, 2500.00, 'MASTER CARTON', 10.000, 0.00, 0.00, 0.00, 0.00, NULL, 'NO PRIMARY CARTON', 10.000, 1.000, 1, '2026-11-24 19:01:48', '2026-12-10 18:40:45'),
(2, 2, 'SUKKARI LISANI', NULL, 1875.00, 'MASTER CARTON', 12.000, 1875.00, 0.00, 0.00, 0.00, NULL, 'BABY CARTON', 3.000, 4.000, 1, '2026-11-26 17:16:15', '2026-12-21 18:01:25'),
(3, 3, 'MAZAFATI HUMAIRA', NULL, 3133.00, 'MASTER CARTON', 6.625, 3133.00, 0.00, 0.00, 0.00, NULL, 'BABY CARTON', 0.552, 12.000, 1, '2026-12-09 18:13:39', '2026-12-09 18:13:39');

-- --------------------------------------------------------

--
-- Table structure for table `logistic_documents`
--

CREATE TABLE `logistic_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `activity_id` int(10) UNSIGNED NOT NULL,
  `document_type` enum('shipper','custom','consignee') NOT NULL,
  `document_name` varchar(150) NOT NULL,
  `document_date` date DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistic_documents`
--

INSERT INTO `logistic_documents` (`id`, `activity_id`, `document_type`, `document_name`, `document_date`, `file_path`, `uploaded_by`, `uploaded_at`) VALUES
(1, 1, 'shipper', 'TREATMENT CERTIFICATE', '2026-10-29', 'input/2026/dates/001/import_documents/shipper/20261126105404_treatment_certificate.jpg', 1, '2026-11-26 16:54:04'),
(2, 1, 'shipper', 'TRUCK BILL OF LOADING (IRAN TO TURKEY)', '2026-10-29', 'input/2026/dates/001/import_documents/shipper/20261126105502_truck_bill_of_loading_iran_to_turkey.jpg', 1, '2026-11-26 16:55:02'),
(3, 1, 'shipper', 'TRANSIT FORM AND LETTER', '2026-10-29', 'input/2026/dates/001/import_documents/shipper/20261126105820_transit_form_and_letter.jpg', 1, '2026-11-26 16:58:20'),
(4, 1, 'shipper', 'PHYTOSANITARY CERTIFICATE', '2026-10-29', 'input/2026/dates/001/import_documents/shipper/20261126105921_phytosanitary_certificate.jpg', 1, '2026-11-26 16:59:21'),
(5, 1, 'shipper', 'INVOICE', '2026-10-29', 'input/2026/dates/001/import_documents/shipper/20261126105957_invoice.jpg', 1, '2026-11-26 16:59:57'),
(6, 2, 'shipper', 'ORIGINAL PROFORMA INVOICE', '2026-10-30', 'input/2026/dates/002/import_documents/shipper/20261126112034_original_proforma_invoice.pdf', 1, '2026-11-26 17:20:34'),
(7, 2, 'shipper', 'PROFORMA INVOICE (CUSTOM)', '2026-10-30', 'input/2026/dates/002/import_documents/shipper/20261126114445_proforma_invoice_custom.docx', 1, '2026-11-26 17:44:45'),
(8, 2, 'shipper', 'PROFORMA INVOICE (REAL)', '2026-10-30', 'input/2026/dates/002/import_documents/shipper/20261126114505_proforma_invoice_real.docx', 1, '2026-11-26 17:45:05'),
(9, 1, 'shipper', 'BILL OF LADING', '2026-11-03', 'input/2026/dates/001/import_documents/shipper/20261126115657_bill_of_lading.jpg', 1, '2026-11-26 17:56:57'),
(10, 1, 'shipper', 'PRIOR NOTICE', '2026-11-03', 'input/2026/dates/001/import_documents/shipper/20261126120329_prior_notice.pdf', 1, '2026-11-26 18:03:29'),
(11, 1, 'shipper', 'INVOICE (CUSTOM)', '2026-11-20', 'input/2026/dates/001/import_documents/shipper/20261126120635_invoice_custom.docx', 1, '2026-11-26 18:06:35'),
(12, 2, 'shipper', 'BILL OF LADING', '2026-10-22', 'input/2026/dates/002/import_documents/shipper/20261127034814_bill_of_lading.pdf', 1, '2026-11-27 09:48:14'),
(13, 2, 'shipper', 'CERTIFICATE OF ORIGIN', '2026-10-22', 'input/2026/dates/002/import_documents/shipper/20261127034940_certificate_of_origin.pdf', 1, '2026-11-27 09:49:40'),
(14, 2, 'shipper', 'PACKING LIST', '2026-10-22', 'input/2026/dates/002/import_documents/shipper/20261127035103_packing_list.pdf', 1, '2026-11-27 09:51:03'),
(15, 2, 'shipper', '(DRAFT) CERTIFICATE OF ORIGIN', '2026-10-22', 'input/2026/dates/002/import_documents/shipper/20261127035242_draft_certificate_of_origin.pdf', 1, '2026-11-27 09:52:42'),
(16, 2, 'shipper', 'PHYTOSANITARY CERTIFICATE', '2026-11-16', 'input/2026/dates/002/import_documents/shipper/20261209060753_phytosanitary_certificate.pdf', 1, '2026-11-27 09:54:40'),
(18, 2, 'shipper', 'SEA WAYBILL', '2026-11-16', 'input/2026/dates/002/import_documents/shipper/20261127035759_sea_waybill.pdf', 1, '2026-11-27 09:57:59'),
(19, 2, 'shipper', 'PRIOR NOTICE', '2026-12-03', 'input/2026/dates/002/import_documents/shipper/20261209064340_prior_notice.pdf', 1, '2026-12-03 17:16:08'),
(20, 2, 'shipper', 'S&P AGREEMENT', '2026-09-18', 'input/2026/dates/002/import_documents/shipper/20261203123928_s_p_agreement.doc', 1, '2026-12-03 18:39:28'),
(21, 2, 'shipper', 'INVOICE', '2026-10-18', 'input/2026/dates/002/import_documents/shipper/20261209063040_invoice.pdf', 1, '2026-12-09 12:30:40'),
(22, 3, 'shipper', 'PHYTOSANITARY CERTIFICATE', '2026-11-16', 'input/2026/dates/003/import_documents/shipper/20261209120912_phytosanitary_certificate.pdf', 1, '2026-12-09 18:09:12'),
(23, 3, 'shipper', 'CERTIFICATE OF ORIGIN', '2026-11-16', 'input/2026/dates/003/import_documents/shipper/20261209121002_certificate_of_origin.pdf', 1, '2026-12-09 18:10:02');

-- --------------------------------------------------------

--
-- Table structure for table `logistic_movements`
--

CREATE TABLE `logistic_movements` (
  `id` int(10) UNSIGNED NOT NULL,
  `logistic_id` int(10) UNSIGNED NOT NULL,
  `source_movement_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `movement_type` enum('in','out','price_adjustment') NOT NULL,
  `stock_source` enum('normal','defective') NOT NULL DEFAULT 'normal',
  `movement_date` date NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `driver_name` varchar(150) DEFAULT NULL,
  `police_number` varchar(30) DEFAULT NULL,
  `qty_primary_package` decimal(12,2) NOT NULL,
  `price` decimal(15,2) DEFAULT NULL COMMENT 'Harga satuan per unit primary package',
  `total_price` decimal(15,2) DEFAULT NULL COMMENT 'qty_primary_package x price',
  `invoice_id` int(10) UNSIGNED DEFAULT NULL,
  `batch_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refund_bank_fees`
--

CREATE TABLE `refund_bank_fees` (
  `id` int(11) NOT NULL,
  `invoice_refund_id` int(11) NOT NULL,
  `fee_amount` decimal(15,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `signature_library`
--

CREATE TABLE `signature_library` (
  `id` int(10) UNSIGNED NOT NULL,
  `signature_name` varchar(191) NOT NULL COMMENT 'Final name, pattern: [name]_[year]',
  `signature_date` date NOT NULL,
  `company_name` varchar(191) NOT NULL DEFAULT '',
  `origin` varchar(191) NOT NULL DEFAULT '',
  `is_main` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `original_filename` varchar(255) NOT NULL,
  `stored_filename` varchar(255) NOT NULL COMMENT 'Actual filename on disk',
  `file_path` varchar(255) NOT NULL COMMENT 'Relative path under storage/document_tools/signatures/',
  `file_ext` varchar(20) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `storage_cost_configs`
--

CREATE TABLE `storage_cost_configs` (
  `id` int(11) NOT NULL,
  `logistic_id` int(11) NOT NULL,
  `cost_type` enum('none','variable','fixed') DEFAULT NULL,
  `fixed_mode` enum('one_time','recurring') DEFAULT NULL,
  `storage_name` varchar(150) DEFAULT NULL,
  `rate_amount` decimal(14,2) DEFAULT NULL,
  `rate_unit` enum('kg','primary','secondary') DEFAULT NULL,
  `period_days` int(11) NOT NULL DEFAULT 30,
  `fixed_amount` decimal(14,2) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `storage_cost_disbursements`
--

CREATE TABLE `storage_cost_disbursements` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `logistic_id` int(11) NOT NULL,
  `batch_type` enum('initial','defective') NOT NULL,
  `batch_ref_id` int(11) NOT NULL DEFAULT 0,
  `period_index` int(11) NOT NULL DEFAULT 0,
  `amount_paid` decimal(14,2) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `storage_cost_period_overrides`
--

CREATE TABLE `storage_cost_period_overrides` (
  `id` int(11) NOT NULL,
  `logistic_id` int(11) NOT NULL,
  `batch_type` enum('initial','defective') NOT NULL,
  `batch_ref_id` int(11) NOT NULL DEFAULT 0,
  `period_index` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `amount_override` decimal(14,2) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `category` enum('disbursement','other') NOT NULL,
  `transaction_date` date NOT NULL,
  `source_bank` varchar(100) NOT NULL DEFAULT '',
  `destination_bank` varchar(100) NOT NULL DEFAULT '',
  `source_account_number` varchar(60) NOT NULL DEFAULT '',
  `source_account_name` varchar(150) NOT NULL DEFAULT '',
  `destination_account_number` varchar(60) NOT NULL DEFAULT '',
  `destination_account_name` varchar(150) NOT NULL DEFAULT '',
  `notes` varchar(500) NOT NULL DEFAULT '',
  `currency` varchar(10) NOT NULL DEFAULT 'IDR',
  `amount` decimal(18,2) NOT NULL,
  `exchange_rate` decimal(18,6) DEFAULT NULL,
  `final_amount_idr` decimal(18,2) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `document_original_name` varchar(255) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `category`, `transaction_date`, `source_bank`, `destination_bank`, `source_account_number`, `source_account_name`, `destination_account_number`, `destination_account_name`, `notes`, `currency`, `amount`, `exchange_rate`, `final_amount_idr`, `document_path`, `document_original_name`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'disbursement', '2026-06-15', 'MANDIRI', 'CIMB BANK BERHAD BIC', '1060 0301 3198 4', 'LISANI ALAF JAYA', '850002311940', 'EDGE SPIRAL SDN BHD', 'RFB PAYMENT FOR INVOICE NO. 423', 'USD', 17000.00, 17690.000000, 300730000.00, 'input/2026/dates/001/disbursement/first_payment_20260615.pdf', 'USD 17K Edge Spiral Sayer.pdf', 1, '2026-11-19 16:56:55', '2026-11-19 16:56:55'),
(2, 'disbursement', '2026-06-15', 'MAYBANK', 'BANK MUAMALAT', 'XXXX XXXX XXXX 9610', 'SYIS BIN SAMSUL BAHRI', '1205 0003 5177 19', 'RAMIN AKBARINAKHJAVANI', 'NILAI TUKAR DICARI MENGGUNAKAN AI, SETARA USD 1,727', 'MYR', 7000.00, 4373.000000, 30611000.00, 'input/2026/dates/001/disbursement/second_payment_20260615.pdf', 'M2U_20260615_1401.pdf', 1, '2026-11-19 18:19:02', '2026-11-19 18:19:02'),
(3, 'disbursement', '2026-09-22', 'MANDIRI', 'AL RAJHI BANK', '1060 0301 3198 4', 'LISANI ALAF JAYA', 'SA8880000631608012022544', 'NAMAA AL-NAKHIL', 'PAYMENT FOR LISANI SUKKARI RUTAB', 'SAR', 54375.00, 4766.000000, 259151250.00, 'input/2026/dates/002/disbursement/first_payment_20260922.jpg', 'IMG-20261030-WA0002 (1).jpg', 1, '2026-11-26 17:35:53', '2026-11-26 17:35:53'),
(4, 'disbursement', '2026-11-20', 'BSI', 'MANDIRI', '1010 3198 42', 'SYIS BIN SAMSUL BAHRI', '1020027799888', 'DYNAMIC CONTAINER', '', 'IDR', 4565900.00, NULL, 4565900.00, 'input/2026/dates/001/disbursement/do_for_container_20261120.jpg', 'WhatsApp Image 2026-11-20 at 12.16.47 PM.jpeg', 1, '2026-11-26 18:44:40', '2026-11-26 18:44:40'),
(5, 'disbursement', '2026-11-21', 'BSI', '', '1010 3198 42', 'SYIS BIN SAMSUL BAHRI', '640261106791634', 'BUKTI PENERIMAAN NEGARA', '', 'IDR', 50529914.00, NULL, 50529914.00, 'input/2026/dates/001/disbursement/tax_fee_pib_20261121.jpg', 'WhatsApp Image 2026-11-21 at 3.03.15 PM.jpeg', 1, '2026-11-26 18:48:48', '2026-11-26 18:48:48'),
(6, 'disbursement', '2026-11-23', 'MANDIRI', 'MANDIRI', '1110 0160 9789 7', 'SYIS BIN SAMSUL BAHRI', '1640005690229', 'RAJA INDRA', 'JASA', 'IDR', 5000000.00, NULL, 5000000.00, 'input/2026/dates/001/disbursement/clearance_fees_i_20261123.jpg', 'WhatsApp Image 2026-11-23 at 9.19.13 AM.jpeg', 1, '2026-11-26 18:52:02', '2026-11-26 18:52:02'),
(7, 'disbursement', '2026-11-24', 'BSI', 'MANDIRI', '1010 3198 42', 'SYIS BIN SAMSUL BAHRI', '1640005690229', 'RAJA INDRA', 'BIAYA CLEARANCE', 'IDR', 8117487.00, NULL, 8117487.00, 'input/2026/dates/001/disbursement/clearance_fee_ii_20261124.jpg', 'WhatsApp Image 2026-11-24 at 2.57.19 PM.jpeg', 1, '2026-11-26 18:57:49', '2026-11-26 18:57:49'),
(8, 'disbursement', '2026-12-08', 'BSI', 'BSI', '1010 3198 42', 'SYIS BIN SAMSUL BAHRI', '7123177414', 'DENI SYAHPUTRA', 'CLEARANCE SUKKARI', 'IDR', 6000000.00, NULL, 6000000.00, 'input/2026/dates/002/disbursement/first_payment_20261208.jpg', 'WhatsApp Image 2026-12-08 at 10.05.00 AM.jpeg', 1, '2026-12-09 12:40:41', '2026-12-09 12:40:41'),
(9, 'disbursement', '2026-10-30', 'MANDIRI', 'AL RAJHI BANK', '1060 0301 3198 4', 'LISANI ALAF JAYA', 'SA8880000631608012022544', 'NAMAA AL-NAKHIL', 'PROFORMA INV PI/01/NAL-LA/XI/25/26', 'SAR', 38438.50, 4836.000000, 185888586.00, 'input/2026/dates/002/disbursement/second_payment_20261030.jpg', 'WhatsApp Image 2026-12-08 at 10.11.52 PM.jpeg', 1, '2026-12-09 12:55:21', '2026-12-09 12:55:21');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_disbursements`
--

CREATE TABLE `transaction_disbursements` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `activity_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `cashflow_type` enum('inflow','outflow','in-out') NOT NULL,
  `transaction_purpose` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaction_disbursements`
--

INSERT INTO `transaction_disbursements` (`id`, `transaction_id`, `activity_id`, `category_id`, `cashflow_type`, `transaction_purpose`, `created_at`) VALUES
(1, 1, 1, 1, 'outflow', 'FIRST PAYMENT', '2026-11-19 16:56:55'),
(2, 2, 1, 1, 'outflow', 'SECOND PAYMENT', '2026-11-19 18:19:02'),
(3, 3, 2, 1, 'outflow', 'FIRST PAYMENT', '2026-11-26 17:35:53'),
(4, 4, 1, 2, 'outflow', 'DO FOR CONTAINER', '2026-11-26 18:44:40'),
(5, 5, 1, 2, 'outflow', 'TAX FEE (PIB)', '2026-11-26 18:48:48'),
(6, 6, 1, 2, 'outflow', 'CLEARANCE FEES I', '2026-11-26 18:52:02'),
(7, 7, 1, 2, 'outflow', 'CLEARANCE FEE II', '2026-11-26 18:57:49'),
(8, 8, 2, 2, 'outflow', 'FIRST PAYMENT', '2026-12-09 12:40:41'),
(9, 9, 2, 1, 'outflow', 'SECOND PAYMENT', '2026-12-09 12:55:21');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `session_token` varchar(64) DEFAULT NULL,
  `session_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `role`, `is_approved`, `created_at`, `last_login`, `session_token`, `session_expires`) VALUES
(1, 'Rais786', '$2y$10$QciWVGPK9aGHjy05rBoXgOWfCAesfocowc0vt4QCMHVeVzsVuGDS6', 'admin', 1, '2026-09-10 21:34:57', '2026-12-21 05:25:19', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_relative_path` (`relative_path`),
  ADD KEY `idx_created_by` (`created_by`);

--
-- Indexes for table `archived_documents`
--
ALTER TABLE `archived_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_title` (`activity_title`),
  ADD KEY `idx_document_date` (`document_date`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bookings_customer` (`customer_id`),
  ADD KEY `idx_bookings_invoice` (`invoice_id`),
  ADD KEY `idx_bookings_status` (`status`);

--
-- Indexes for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking_items_booking` (`booking_id`),
  ADD KEY `idx_booking_items_logistic` (`logistic_id`);

--
-- Indexes for table `booking_item_releases`
--
ALTER TABLE `booking_item_releases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking_item_releases_item` (`booking_item_id`),
  ADD KEY `idx_booking_item_releases_movement` (`movement_id`);

--
-- Indexes for table `company_documents`
--
ALTER TABLE `company_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_document_date` (`document_date`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_year_customer` (`year`,`customer_name`);

--
-- Indexes for table `customer_credit_applications`
--
ALTER TABLE `customer_credit_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cca_payment` (`invoice_payment_id`),
  ADD KEY `idx_cca_source` (`credit_source_id`);

--
-- Indexes for table `customer_credit_refunds`
--
ALTER TABLE `customer_credit_refunds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice_refund_id` (`invoice_refund_id`),
  ADD KEY `idx_credit_source_id` (`credit_source_id`);

--
-- Indexes for table `customer_credit_sources`
--
ALTER TABLE `customer_credit_sources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ccs_customer` (`customer_id`),
  ADD KEY `idx_ccs_customer_remaining` (`customer_id`,`remaining_amount`),
  ADD KEY `idx_ccs_origin_invoice` (`origin_ref_invoice_id`),
  ADD KEY `idx_ccs_origin_payment` (`origin_invoice_payment_id`);

--
-- Indexes for table `customer_item_prices`
--
ALTER TABLE `customer_item_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_logistic` (`logistic_id`);

--
-- Indexes for table `defective_stock_events`
--
ALTER TABLE `defective_stock_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_defective_stock_events_logistic` (`logistic_id`);

--
-- Indexes for table `disbursement_additional_documents`
--
ALTER TABLE `disbursement_additional_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_dad_transaction_id` (`transaction_id`);

--
-- Indexes for table `disbursement_bank_fees`
--
ALTER TABLE `disbursement_bank_fees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_disbursement_bank_fees_transaction_id` (`transaction_id`);

--
-- Indexes for table `disbursement_categories`
--
ALTER TABLE `disbursement_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_disbursement_category_name` (`category_name`);

--
-- Indexes for table `edited_documents`
--
ALTER TABLE `edited_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_title` (`activity_title`);

--
-- Indexes for table `investors`
--
ALTER TABLE `investors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_investors_name` (`investor_name`);

--
-- Indexes for table `investor_activity_allocations`
--
ALTER TABLE `investor_activity_allocations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_alloc_investor_activity` (`investor_id`,`activity_id`),
  ADD KEY `idx_alloc_activity` (`activity_id`);

--
-- Indexes for table `investor_activity_settings`
--
ALTER TABLE `investor_activity_settings`
  ADD PRIMARY KEY (`activity_id`);

--
-- Indexes for table `investor_deposits`
--
ALTER TABLE `investor_deposits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_deposits_investor` (`investor_id`),
  ADD KEY `idx_deposits_date` (`deposit_date`);

--
-- Indexes for table `investor_profit_payments`
--
ALTER TABLE `investor_profit_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_profitpay_investor` (`investor_id`),
  ADD KEY `idx_profitpay_date` (`payment_date`);

--
-- Indexes for table `investor_support_expenses`
--
ALTER TABLE `investor_support_expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_support_investor` (`investor_id`),
  ADD KEY `idx_support_date` (`expense_date`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_invoice_number` (`invoice_number`),
  ADD UNIQUE KEY `uniq_customer_period_seq` (`customer_id`,`period_year`,`period_month`,`sequence_number`),
  ADD KEY `idx_customer_status` (`customer_id`,`status`);

--
-- Indexes for table `invoice_payments`
--
ALTER TABLE `invoice_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice_payments_invoice` (`invoice_id`),
  ADD KEY `idx_invoice_payments_customer` (`customer_id`);

--
-- Indexes for table `invoice_refunds`
--
ALTER TABLE `invoice_refunds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice_refunds_customer` (`customer_id`);

--
-- Indexes for table `letterhead_library`
--
ALTER TABLE `letterhead_library`
  ADD PRIMARY KEY (`id`),
  ADD KEY `company_name` (`company_name`),
  ADD KEY `is_main` (`is_main`);

--
-- Indexes for table `logistics`
--
ALTER TABLE `logistics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_activity_product` (`activity_id`,`product_name`),
  ADD KEY `idx_logistics_activity` (`activity_id`);

--
-- Indexes for table `logistic_documents`
--
ALTER TABLE `logistic_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity` (`activity_id`);

--
-- Indexes for table `logistic_movements`
--
ALTER TABLE `logistic_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logistic` (`logistic_id`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_invoice` (`invoice_id`),
  ADD KEY `idx_movements_batch` (`batch_id`),
  ADD KEY `idx_lm_source_movement` (`source_movement_id`);

--
-- Indexes for table `refund_bank_fees`
--
ALTER TABLE `refund_bank_fees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_refund_bank_fees_refund` (`invoice_refund_id`);

--
-- Indexes for table `signature_library`
--
ALTER TABLE `signature_library`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_signature_date` (`signature_date`),
  ADD KEY `idx_company_origin` (`company_name`,`origin`),
  ADD KEY `idx_is_main` (`is_main`);

--
-- Indexes for table `storage_cost_configs`
--
ALTER TABLE `storage_cost_configs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_storage_cost_logistic` (`logistic_id`);

--
-- Indexes for table `storage_cost_disbursements`
--
ALTER TABLE `storage_cost_disbursements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_scd_transaction` (`transaction_id`),
  ADD KEY `idx_scd_period` (`logistic_id`,`batch_type`,`batch_ref_id`,`period_index`);

--
-- Indexes for table `storage_cost_period_overrides`
--
ALTER TABLE `storage_cost_period_overrides`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_storage_cost_period` (`logistic_id`,`batch_type`,`batch_ref_id`,`period_index`),
  ADD KEY `idx_storage_cost_period_logistic` (`logistic_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_txn_date` (`transaction_date`),
  ADD KEY `idx_txn_category` (`category`);

--
-- Indexes for table `transaction_disbursements`
--
ALTER TABLE `transaction_disbursements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_txn` (`transaction_id`),
  ADD KEY `idx_activity` (`activity_id`),
  ADD KEY `idx_td_category` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `archived_documents`
--
ALTER TABLE `archived_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `booking_items`
--
ALTER TABLE `booking_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `booking_item_releases`
--
ALTER TABLE `booking_item_releases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `company_documents`
--
ALTER TABLE `company_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer_credit_applications`
--
ALTER TABLE `customer_credit_applications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_credit_refunds`
--
ALTER TABLE `customer_credit_refunds`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_credit_sources`
--
ALTER TABLE `customer_credit_sources`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_item_prices`
--
ALTER TABLE `customer_item_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `defective_stock_events`
--
ALTER TABLE `defective_stock_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `disbursement_additional_documents`
--
ALTER TABLE `disbursement_additional_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `disbursement_bank_fees`
--
ALTER TABLE `disbursement_bank_fees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `disbursement_categories`
--
ALTER TABLE `disbursement_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `edited_documents`
--
ALTER TABLE `edited_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `investors`
--
ALTER TABLE `investors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `investor_activity_allocations`
--
ALTER TABLE `investor_activity_allocations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `investor_deposits`
--
ALTER TABLE `investor_deposits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `investor_profit_payments`
--
ALTER TABLE `investor_profit_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `investor_support_expenses`
--
ALTER TABLE `investor_support_expenses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `invoice_payments`
--
ALTER TABLE `invoice_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `invoice_refunds`
--
ALTER TABLE `invoice_refunds`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `letterhead_library`
--
ALTER TABLE `letterhead_library`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logistics`
--
ALTER TABLE `logistics`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `logistic_documents`
--
ALTER TABLE `logistic_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `logistic_movements`
--
ALTER TABLE `logistic_movements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refund_bank_fees`
--
ALTER TABLE `refund_bank_fees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `signature_library`
--
ALTER TABLE `signature_library`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `storage_cost_configs`
--
ALTER TABLE `storage_cost_configs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `storage_cost_disbursements`
--
ALTER TABLE `storage_cost_disbursements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `storage_cost_period_overrides`
--
ALTER TABLE `storage_cost_period_overrides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `transaction_disbursements`
--
ALTER TABLE `transaction_disbursements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `investor_activity_allocations`
--
ALTER TABLE `investor_activity_allocations`
  ADD CONSTRAINT `fk_alloc_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`),
  ADD CONSTRAINT `fk_alloc_investor` FOREIGN KEY (`investor_id`) REFERENCES `investors` (`id`);

--
-- Constraints for table `investor_activity_settings`
--
ALTER TABLE `investor_activity_settings`
  ADD CONSTRAINT `fk_settings_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`);

--
-- Constraints for table `investor_deposits`
--
ALTER TABLE `investor_deposits`
  ADD CONSTRAINT `fk_deposits_investor` FOREIGN KEY (`investor_id`) REFERENCES `investors` (`id`);

--
-- Constraints for table `investor_profit_payments`
--
ALTER TABLE `investor_profit_payments`
  ADD CONSTRAINT `fk_profitpay_investor` FOREIGN KEY (`investor_id`) REFERENCES `investors` (`id`);

--
-- Constraints for table `investor_support_expenses`
--
ALTER TABLE `investor_support_expenses`
  ADD CONSTRAINT `fk_support_investor` FOREIGN KEY (`investor_id`) REFERENCES `investors` (`id`);

--
-- Constraints for table `logistics`
--
ALTER TABLE `logistics`
  ADD CONSTRAINT `fk_logistics_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `logistic_documents`
--
ALTER TABLE `logistic_documents`
  ADD CONSTRAINT `fk_logdoc_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `logistic_movements`
--
ALTER TABLE `logistic_movements`
  ADD CONSTRAINT `fk_lm_source_movement` FOREIGN KEY (`source_movement_id`) REFERENCES `logistic_movements` (`id`),
  ADD CONSTRAINT `fk_logmov_logistic` FOREIGN KEY (`logistic_id`) REFERENCES `logistics` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
