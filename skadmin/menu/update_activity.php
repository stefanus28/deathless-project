<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Proses update status aktivitas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activity_id'])) {
    $activityId = (int)$_POST['activity_id'];
    $status = in_array($_POST['status'], ['completed', 'rejected']) ? $_POST['status'] : 'pending';
    $adminNote = isset($_POST['admin_note']) ? htmlspecialchars($_POST['admin_note']) : null;
    
    try {
        $pdo->beginTransaction();
        
        // 1. Dapatkan detail aktivitas
        $stmt = $pdo->prepare("
            SELECT * FROM reseller_activities
            WHERE id = ? AND status = 'pending'
            FOR UPDATE
        ");
        $stmt->execute([$activityId]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$activity) {
            throw new Exception("Aktivitas tidak ditemukan atau sudah diproses");
        }
        
        // 2. Update status aktivitas
        $pdo->prepare("
            UPDATE reseller_activities
            SET status = ?, admin_note = ?, processed_at = NOW()
            WHERE id = ?
        ")->execute([$status, $adminNote, $activityId]);
        
        // 3. Jika aktivitas adalah penarikan, update tabel commission_withdrawals
        if ($activity['activity_type'] === 'withdrawal') {
            $pdo->prepare("
                UPDATE commission_withdrawals
                SET status = ?, processed_at = NOW()
                WHERE reseller_id = ? AND amount = ? 
                AND created_at = ? AND status = 'pending'
            ")->execute([
                $status,
                $activity['reseller_id'],
                $activity['amount'],
                $activity['created_at']
            ]);
        }
        
        // 4. Jika ditolak, kembalikan komisi
        if ($status === 'rejected' && $activity['activity_type'] === 'withdrawal') {
            $pdo->prepare("
                UPDATE users
                SET total_commission = total_commission + ?
                WHERE id = ?
            ")->execute([$activity['amount'], $activity['reseller_id']]);
        }
        
        // 5. Buat notifikasi untuk reseller
        $message = "Aktivitas #{$activityId} telah diupdate ke status " . strtoupper($status);
        if ($adminNote) {
            $message .= " dengan catatan: {$adminNote}";
        }
        
        $pdo->prepare("
            INSERT INTO notifications
            (user_id, title, message)
            VALUES (?, 'Update Aktivitas', ?)
        ")->execute([$activity['reseller_id'], $message]);
        
        $pdo->commit();
        
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Status aktivitas berhasil diperbarui'
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => $e->getMessage()
        ];
    }
    
    header("Location: kelola_reseller.php");
    exit();
}

// Redirect jika diakses langsung
header("Location: kelola_reseller.php");
exit();