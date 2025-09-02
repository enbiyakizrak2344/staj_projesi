<?php
require_once __DIR__ . '/../config.php';
$error = '';
$success = '';
// Rol ekle
if (isset($_POST['add_role'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name) {
        try {
            $pdo->prepare('INSERT INTO roles (name) VALUES (?)')->execute([$name]);
            $success = 'Rol eklendi!';
        } catch (PDOException $e) {
            $error = 'Rol zaten var!';
        }
    } else {
        $error = 'Rol adı boş olamaz!';
    }
}
// Rol sil
if (isset($_GET['delete_role'])) {
    $pdo->prepare('DELETE FROM roles WHERE id=?')->execute([(int)$_GET['delete_role']]);
    $success = 'Rol silindi!';
}
$roles = $pdo->query('SELECT * FROM roles')->fetchAll();
?>
<div class='row'>
    <div class='col-md-6'>
        <h5>Rol Ekle</h5>
        <?php if($error): ?><div class='alert alert-danger'><?php echo $error; ?></div><?php endif; ?>
        <?php if($success): ?><div class='alert alert-success'><?php echo $success; ?></div><?php endif; ?>
        <form method='post'>
            <div class='mb-2'><input type='text' name='name' class='form-control' placeholder='Rol Adı' required></div>
            <button type='submit' name='add_role' class='btn btn-success'>Ekle</button>
        </form>
    </div>
    <div class='col-md-6'>
        <h5>Roller</h5>
        <table class='table table-bordered table-sm'>
            <thead><tr><th>#</th><th>Rol</th><th>Sil</th></tr></thead>
            <tbody>
            <?php foreach($roles as $i=>$r): ?>
                <tr>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($r['name']); ?></td>
                    <td><a href='?tab=roles&delete_role=<?php echo $r['id']; ?>' class='btn btn-danger btn-sm' onclick='return confirm("Silinsin mi?")'>Sil</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
