<?php

namespace App\Contracts;

/**
 * Penanda model master data global (docs/prd/feature/09-audit-trail.md BR-ACT-16): datanya
 * dipakai semua unit, jadi log perubahannya tidak dimiliki unit Pelaku.
 *
 * AuditOwnerUnitResolver tidak jatuh ke assignment aktif Pelaku untuk model ini, sehingga
 * `audit_logs.organization_unit_id` NULL dan baris hanya terlihat scope ALL. Pengecualian:
 * wilayah (Country/Province/City/Outlet) yang sudah dipetakan ke Organization Unit memakai
 * unit itu (lihat AuditOwnerUnitResolver::forRecord()).
 */
interface GlobalMasterData {}
