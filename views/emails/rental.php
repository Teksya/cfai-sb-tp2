<div style="font-family: Arial, Helvetica, sans-serif; max-width: 560px; margin: 0 auto; padding: 32px 24px; color: #202124;">
    <p style="font-size: 20px; font-weight: bold; margin: 0 0 32px;">Spawn<span style="color: #3d7bfd;">ly</span></p>
    <h1 style="font-size: 24px; font-weight: normal; margin: 0 0 16px;">Location confirmée</h1>
    <p style="line-height: 1.6; color: #5f6368;">Bonjour <?= e($name) ?>, votre serveur <strong style="color: #202124;"><?= e($serverName) ?></strong> est réservé.</p>
    <table style="width: 100%; border-collapse: collapse; margin: 24px 0;">
        <tr>
            <td style="padding: 8px 0; color: #5f6368;">Durée</td>
            <td style="padding: 8px 0; text-align: right;"><?= (int) $months ?> mois</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #5f6368;">Début</td>
            <td style="padding: 8px 0; text-align: right;"><?= e($startDate) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #5f6368;">Fin</td>
            <td style="padding: 8px 0; text-align: right;"><?= e($endDate) ?></td>
        </tr>
        <tr>
            <td style="padding: 12px 0; border-top: 1px solid #dadce0; font-weight: bold;">Total</td>
            <td style="padding: 12px 0; border-top: 1px solid #dadce0; text-align: right; font-weight: bold;"><?= price($total) ?></td>
        </tr>
    </table>
    <a href="<?= e($appUrl) ?>/rentals" style="display: inline-block; background: #3d7bfd; color: #ffffff; padding: 12px 24px; border-radius: 999px; text-decoration: none; font-weight: bold;">Voir mes locations</a>
</div>
