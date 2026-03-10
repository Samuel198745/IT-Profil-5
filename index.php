<?php
session_start();

// Načtení dat z JSON souboru
$filePath = __DIR__ . '/profile.json';
$interests = [];

if (file_exists($filePath)) {
    $jsonContent = file_get_contents($filePath);
    $interests = json_decode($jsonContent, true) ?? [];
}

// Zpracování formuláře
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_interest']) && !empty($_POST['add_interest'])) {
        // Přidání zájmu
        $newInterest = trim($_POST['add_interest']);
        
        // Kontrola duplicity (bez ohledu na velikost písmen)
        $interestExists = in_array(strtolower($newInterest), array_map('strtolower', $interests));
        
        if ($interestExists) {
            $_SESSION['message'] = 'Tento zájem už existuje.';
            $_SESSION['message_type'] = 'error';
        } else {
            $interests[] = $newInterest;
            file_put_contents($filePath, json_encode($interests, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $_SESSION['message'] = 'Zájem byl úspěšně přidán.';
            $_SESSION['message_type'] = 'success';
        }
        
        header('Location: index.php');
        exit;
    }
    
    if (isset($_POST['delete_interest']) && isset($_POST['delete_id'])) {
        // Smazání zájmu
        $deleteId = (int)$_POST['delete_id'];
        
        if (isset($interests[$deleteId])) {
            unset($interests[$deleteId]);
            $interests = array_values($interests);
            file_put_contents($filePath, json_encode($interests, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $_SESSION['message'] = 'Zájem byl odstraněn.';
            $_SESSION['message_type'] = 'success';
        }
        
        header('Location: index.php');
        exit;
    }
    
    if (isset($_POST['edit_interest']) && isset($_POST['edit_id']) && !empty($_POST['edit_interest'])) {
        // Editace zájmu
        $editId = (int)$_POST['edit_id'];
        $newValue = trim($_POST['edit_interest']);
        
        if (isset($interests[$editId])) {
            // Kontrola duplicity (bez ohledu na velikost písmen)
            $interestExists = in_array(
                strtolower($newValue),
                array_map('strtolower', array_diff($interests, $interests[$editId] !== null ? [$interests[$editId]] : []))
            );
            
            if ($interestExists) {
                $_SESSION['message'] = 'Tento zájem už existuje.';
                $_SESSION['message_type'] = 'error';
            } else {
                $interests[$editId] = $newValue;
                file_put_contents($filePath, json_encode($interests, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                $_SESSION['message'] = 'Zájem byl upraven.';
                $_SESSION['message_type'] = 'success';
            }
        }
        
        header('Location: index.php');
        exit;
    }
}

// Ověření prázdného pole  
$editId = null;
$editValue = '';
if (isset($_GET['edit']) && isset($interests[(int)$_GET['edit']])) {
    $editId = (int)$_GET['edit'];
    $editValue = $interests[$editId];
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Správa zájmů - IT Profil 5</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Správa zájmů</h1>
        
        <!-- Zprávy -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message message-<?php echo htmlspecialchars($_SESSION['message_type']); ?>">
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>
        
        <!-- Formulář -->
        <div class="form-section">
            <h2><?php echo $editId !== null ? 'Upravit zájem' : 'Přidat nový zájem'; ?></h2>
            <form method="POST" class="interest-form">
                <div class="form-group">
                    <input 
                        type="text" 
                        name="<?php echo $editId !== null ? 'edit_interest' : 'add_interest'; ?>" 
                        placeholder="Zadejte zájem"
                        value="<?php echo htmlspecialchars($editValue); ?>"
                        required
                    >
                    <?php if ($editId !== null): ?>
                        <input type="hidden" name="edit_id" value="<?php echo htmlspecialchars($editId); ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $editId !== null ? 'Uložit změny' : 'Přidat'; ?>
                    </button>
                    <?php if ($editId !== null): ?>
                        <a href="index.php" class="btn btn-secondary">Zrušit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Seznam zájmů -->
        <div class="interests-section">
            <h2>Seznam zájmů (<?php echo count($interests); ?>)</h2>
            
            <?php if (empty($interests)): ?>
                <p class="empty-message">Zatím nemáte žádné zájmy. Přidejte si nějaký!</p>
            <?php else: ?>
                <ul class="interests-list">
                    <?php foreach ($interests as $index => $interest): ?>
                        <li class="interest-item">
                            <span class="interest-text">
                                <?php echo htmlspecialchars($interest); ?>
                            </span>
                            <div class="interest-actions">
                                <a href="?edit=<?php echo $index; ?>" class="btn btn-edit">Upravit</a>
                                <form method="POST" class="delete-form" onsubmit="return confirm('Opravdu chcete smazat tento zájem?');">
                                    <input type="hidden" name="delete_id" value="<?php echo $index; ?>">
                                    <button type="submit" name="delete_interest" class="btn btn-delete">Smazat</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
