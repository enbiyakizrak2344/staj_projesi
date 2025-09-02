<?php
require_once __DIR__ . '/../config.php';
$error = '';
$success = '';
// Marka ekle
if (isset($_POST['add_brand'])) {
    $brand = trim($_POST['brand'] ?? '');
    if ($brand) {
        try {
            $pdo->prepare('INSERT INTO brands (name) VALUES (?)')->execute([$brand]);
            $success = 'Marka eklendi!';
        } catch (PDOException $e) {
            $error = 'Marka zaten var!';
        }
    } else {
        $error = 'Marka adı boş olamaz!';
    }
}
// AJAX Marka sil (POST request)
if (isset($_POST['delete_brand'])) {
    $brand_id = (int)$_POST['delete_brand'];
    
    // Önce bu markaya ait demirbaş var mı kontrol et
    $asset_count = $pdo->prepare('SELECT COUNT(*) FROM assets WHERE brand_id = ?');
    $asset_count->execute([$brand_id]);
    $count = $asset_count->fetchColumn();
    
    // AJAX response için JSON döndür
    header('Content-Type: application/json');
    
    if ($count > 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => "Bu marka silinemez! $count adet demirbaş bu markaya ait."
        ]);
        exit;
    } else {
        // Önce modelleri sil
        $pdo->prepare('DELETE FROM models WHERE brand_id = ?')->execute([$brand_id]);
        // Sonra markayı sil
        $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([$brand_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Marka başarıyla silindi!'
        ]);
        exit;
    }
}
// Marka sil (GET request - eski yöntem)
if (isset($_GET['delete_brand'])) {
    $brand_id = (int)$_GET['delete_brand'];
    
    // Önce bu markaya ait demirbaş var mı kontrol et
    $asset_count = $pdo->prepare('SELECT COUNT(*) FROM assets WHERE brand_id = ?');
    $asset_count->execute([$brand_id]);
    $count = $asset_count->fetchColumn();
    
    if ($count > 0) {
        $error = "Bu marka silinemez! $count adet demirbaş bu markaya ait.";
    } else {
        // Güvenli silme - önce modelleri sil
        $pdo->prepare('DELETE FROM models WHERE brand_id = ?')->execute([$brand_id]);
        // Sonra markayı sil
        $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([$brand_id]);
        $success = 'Marka başarıyla silindi!';
    }
}

// Kullanılmayan markaları toplu sil
if (isset($_POST['delete_unused_brands'])) {
    $unused_brands = $pdo->query('
        SELECT b.id FROM brands b 
        WHERE (SELECT COUNT(*) FROM assets WHERE brand_id = b.id) = 0
    ')->fetchAll();
    
    $deleted_count = 0;
    foreach ($unused_brands as $brand) {
        // Önce modelleri sil
        $pdo->prepare('DELETE FROM models WHERE brand_id = ?')->execute([$brand['id']]);
        // Sonra markayı sil
        $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([$brand['id']]);
        $deleted_count++;
    }
    
    if ($deleted_count > 0) {
        $success = "$deleted_count adet kullanılmayan marka silindi!";
    } else {
        $error = "Silinecek kullanılmayan marka bulunamadı.";
    }
}
// Model ekle
if (isset($_POST['add_model'])) {
    $model = trim($_POST['model'] ?? '');
    $brand_id = $_POST['brand_id'] ?? '';
    if ($model && $brand_id) {
        try {
            $pdo->prepare('INSERT INTO models (brand_id, name) VALUES (?, ?)')->execute([$brand_id, $model]);
            $success = 'Model eklendi!';
        } catch (PDOException $e) {
            $error = 'Model zaten var!';
        }
    } else {
        $error = 'Tüm alanları doldurun!';
    }
}
// Model sil
if (isset($_GET['delete_model'])) {
    $pdo->prepare('DELETE FROM models WHERE id=?')->execute([(int)$_GET['delete_model']]);
    $success = 'Model silindi!';
}
$brands = $pdo->query('
    SELECT b.*, 
           (SELECT COUNT(*) FROM assets WHERE brand_id = b.id) as asset_count
    FROM brands b 
    ORDER BY b.name
')->fetchAll();
$models = $pdo->query('SELECT m.*, b.name as brand FROM models m JOIN brands b ON m.brand_id=b.id ORDER BY b.name, m.name')->fetchAll();
?>
<div class='row'>
    <div class='col-md-6'>
        <h5>Marka Ekle 
            <form method="post" style="display: inline; float: right;" onsubmit="return confirm('Kullanılmayan tüm markaları silmek istediğinizden emin misiniz?');">
                <button type="submit" name="delete_unused_brands" class="btn btn-warning btn-sm">
                    <i class="fas fa-trash"></i> Kullanılmayanları Sil
                </button>
            </form>
        </h5>
        <?php if($error): ?><div class='alert alert-danger'><?php echo $error; ?></div><?php endif; ?>
        <?php if($success): ?><div class='alert alert-success'><?php echo $success; ?></div><?php endif; ?>
        <form method='post'>
            <div class='mb-2'><input type='text' name='brand' class='form-control' placeholder='Marka Adı' required></div>
            <button type='submit' name='add_brand' class='btn btn-success'>Ekle</button>
        </form>
        <h5 class='mt-4'>Markalar 
            <small class='text-muted'>(<span class='text-danger'>Kırmızı</span>: Silinebilir, <span class='text-warning'>Sarı</span>: Kullanımda)</small>
        </h5>
        <table class='table table-bordered table-sm'>
            <thead><tr><th>#</th><th>Marka</th><th>Demirbaş Sayısı</th><th>Durum</th><th>İşlem</th></tr></thead>
            <tbody>
            <?php foreach($brands as $i=>$b): ?>
                <tr class='<?php echo $b['asset_count'] > 0 ? 'table-warning' : 'table-light'; ?>'>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($b['name']); ?></td>
                    <td>
                        <span class='badge bg-<?php echo $b['asset_count'] > 0 ? 'primary' : 'secondary'; ?>'>
                            <?php echo $b['asset_count']; ?> adet
                        </span>
                    </td>
                    <td>
                        <?php if ($b['asset_count'] > 0): ?>
                            <span class='badge bg-warning text-dark'>Kullanımda</span>
                        <?php else: ?>
                            <span class='badge bg-success'>Silinebilir</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($b['asset_count'] > 0): ?>
                            <button class='btn btn-secondary btn-sm' disabled title='Bu marka kullanıldığı için silinemez'>
                                Silinemez
                            </button>
                        <?php else: ?>
                            <a href='?tab=brands&delete_brand=<?php echo $b['id']; ?>' 
                               class='btn btn-danger btn-sm' 
                               onclick='return confirm("\"<?php echo htmlspecialchars($b['name']); ?>\" markasını silmek istediğinizden emin misiniz?")'>
                                Sil
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class='col-md-6'>
        <h5>Model Ekle</h5>
        <form method='post'>
            <div class='mb-2'><select name='brand_id' class='form-control' required><option value=''>Marka Seç</option><?php foreach($brands as $b){echo "<option value='{$b['id']}'>{$b['name']}</option>";}?></select></div>
            <div class='mb-2'><input type='text' name='model' class='form-control' placeholder='Model Adı' required></div>
            <button type='submit' name='add_model' class='btn btn-success'>Ekle</button>
        </form>
        <h5 class='mt-4'>Modeller</h5>
        <table class='table table-bordered table-sm'>
            <thead><tr><th>#</th><th>Marka</th><th>Model</th><th>Sil</th></tr></thead>
            <tbody>
            <?php foreach($models as $i=>$m): ?>
                <tr>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($m['brand']); ?></td>
                    <td><?php echo htmlspecialchars($m['name']); ?></td>
                    <td><a href='?tab=brands&delete_model=<?php echo $m['id']; ?>' class='btn btn-danger btn-sm' onclick='return confirm("Silinsin mi?")'>Sil</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
