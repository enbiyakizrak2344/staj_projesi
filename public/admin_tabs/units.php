<?php
require_once __DIR__ . '/../config.php';
$error = '';
$success = '';
// Birim ekle
if (isset($_POST['add_unit'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';
    if ($name && $type) {
        try {
            $pdo->prepare('INSERT INTO units (name, type) VALUES (?, ?)')->execute([$name, $type]);
            $success = 'Birim eklendi!';
        } catch (PDOException $e) {
            $error = 'Birim zaten var!';
        }
    } else {
        $error = 'Tüm alanları doldurun!';
    }
}
// Birim sil
if (isset($_GET['delete_unit'])) {
    $pdo->prepare('DELETE FROM units WHERE id=?')->execute([(int)$_GET['delete_unit']]);
    $success = 'Birim silindi!';
}
$units = $pdo->query('SELECT * FROM units')->fetchAll();
?>
<div class='row'>
    <div class='col-md-6'>
        <h5>Birim Ekle</h5>
        <?php if($error): ?><div class='alert alert-danger'><?php echo $error; ?></div><?php endif; ?>
        <?php if($success): ?><div class='alert alert-success'><?php echo $success; ?></div><?php endif; ?>
        <form method='post'>
            <div class='mb-2'><input type='text' name='name' class='form-control' placeholder='Birim Adı' required></div>
            <div class='mb-2'><select name='type' class='form-control' required><option value=''>Tür</option><option>Fakülte</option><option>Daire</option><option>Enstitü</option><option>Yüksekokul</option><option>Diğer</option></select></div>
            <button type='submit' name='add_unit' class='btn btn-success'>Ekle</button>
        </form>
    </div>
    <div class='col-md-6'>
        <h5>Birimler</h5>
        <table class='table table-bordered table-sm'>
            <thead><tr><th>#</th><th>Birim</th><th>Tür</th><th>Sil</th></tr></thead>
            <tbody>
            <?php foreach($units as $i=>$u): ?>
                <tr>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($u['name']); ?></td>
                    <td><?php echo htmlspecialchars($u['type']); ?></td>
                    <td><a href='?tab=units&delete_unit=<?php echo $u['id']; ?>' class='btn btn-danger btn-sm' onclick='return confirm("Silinsin mi?")'>Sil</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
