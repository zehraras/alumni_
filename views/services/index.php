<?php
// External Services Hub View (AI Career Assistant + Digital Alumni Card + City Weather)
$weather = $alumniCard['weather'] ?? [];
?>

<div style="margin-bottom: 2rem;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <span class="badge" style="margin-bottom: 0.4rem;">🔌 External Services &bull; Controller &rarr; Service &rarr; Provider</span>
            <h1 style="font-size: 2rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                AI Kariyer Asistanı & Dijital Mezun Kartı
            </h1>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 0.25rem;">
                Dış servis entegrasyonları: <strong>AI Career Engine (Gemini/OpenAI)</strong>, <strong>QRServer API</strong> ve <strong>Open-Meteo Canlı Hava Durumu</strong>.
            </p>
        </div>
    </div>

    <!-- Profile Selector Bar -->
    <div class="card" style="padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;">
        <form action="<?= htmlspecialchars($prefix . '/services') ?>" method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 220px;">
                <label for="user_id">İncelenecek Mezun Profili</label>
                <select id="user_id" name="user_id">
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= ((int)$u['id'] === (int)$targetUser['id']) ? 'selected' : '' ?>>
                            #<?= (int)$u['id'] ?> - <?= htmlspecialchars(($u['İsim'] ?? $u['isim'] ?? '') . ' ' . ($u['Soyisim'] ?? $u['soyisim'] ?? '')) ?> (<?= htmlspecialchars($u['Şehir'] ?? $u['sehir'] ?? 'İstanbul') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 180px;">
                <label for="city">Şehir Hava Durumu Testi (Opsiyonel)</label>
                <input type="text" id="city" name="city" value="<?= htmlspecialchars($_GET['city'] ?? '') ?>" placeholder="Örn: Ankara, İzmir, London">
            </div>
            <button type="submit" class="btn">🔄 Kartı & Hava Durumunu Yenile</button>
        </form>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.75rem;">
        <!-- Left: Digital Alumni ID Card + Live Open-Meteo Weather -->
        <div class="card" style="margin-bottom: 0;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--text-main);">
                    🪪 Dijital Mezun Kartı
                </h2>
                <span class="badge" style="background: #eff6ff; color: #1d4ed8; font-size: 0.75rem;">
                    <?= htmlspecialchars($alumniCard['card_code']) ?>
                </span>
            </div>

            <!-- Card Visual -->
            <div style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: white; border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-md); margin-bottom: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                    <div>
                        <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85; margin-bottom: 0.25rem;">
                            🎓 AlumniSystem Verified ID
                        </div>
                        <div style="font-size: 1.35rem; font-weight: 800; margin-bottom: 0.25rem;">
                            <?= htmlspecialchars($alumniCard['full_name']) ?>
                        </div>
                        <div style="font-size: 0.88rem; opacity: 0.9;">
                            <?= htmlspecialchars($alumniCard['position']) ?>
                        </div>
                    </div>
                    <div style="background: white; padding: 0.35rem; border-radius: 8px; flex-shrink: 0;">
                        <img src="<?= htmlspecialchars($alumniCard['qr_image_url']) ?>" alt="Alumni QR Code" width="86" height="86" style="display: block;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.2); font-size: 0.82rem;">
                    <div>
                        <span style="opacity: 0.75; display: block;">Bölüm</span>
                        <strong><?= htmlspecialchars($alumniCard['department']) ?></strong>
                    </div>
                    <div>
                        <span style="opacity: 0.75; display: block;">Mezuniyet / Rol</span>
                        <strong><?= htmlspecialchars((string)$alumniCard['graduation_year']) ?> &bull; <?= htmlspecialchars(ucfirst($alumniCard['role'])) ?></strong>
                    </div>
                </div>
            </div>

            <!-- Live City Weather (Open-Meteo Provider) -->
            <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.15rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <div style="font-size: 2rem; line-height: 1;"><?= htmlspecialchars($weather['icon'] ?? '🌤️') ?></div>
                    <div>
                        <div style="font-weight: 700; color: var(--text-main); font-size: 0.98rem;">
                            <?= htmlspecialchars($weather['city'] ?? $alumniCard['city']) ?>
                            <?= !empty($weather['country']) ? ', ' . htmlspecialchars($weather['country']) : '' ?>
                        </div>
                        <div style="font-size: 0.82rem; color: var(--text-muted);">
                            <?= htmlspecialchars($weather['description'] ?? 'Hava durumu') ?>
                            <?php if (isset($weather['wind_kmh']) && $weather['wind_kmh'] !== null): ?>
                                &bull; Rüzgar: <?= htmlspecialchars((string)$weather['wind_kmh']) ?> km/s
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <?php if (isset($weather['temperature_c']) && $weather['temperature_c'] !== null): ?>
                        <div style="font-size: 1.5rem; font-weight: 800; color: var(--primary);">
                            <?= htmlspecialchars((string)$weather['temperature_c']) ?>°C
                        </div>
                    <?php endif; ?>
                    <span style="font-size: 0.72rem; color: var(--text-muted);">
                        <?= htmlspecialchars($weather['provider'] ?? 'Open-Meteo API') ?>
                    </span>
                </div>
            </div>

            <div style="margin-top: 1rem; font-size: 0.8rem; color: var(--text-muted);">
                JSON API: <a href="<?= htmlspecialchars($prefix . '/api/services/alumni-card/' . (int)$targetUser['id']) ?>" target="_blank" style="color: var(--primary); font-family: monospace;">/api/services/alumni-card/<?= (int)$targetUser['id'] ?></a>
            </div>
        </div>

        <!-- Right: AI Career & Cover Letter Assistant -->
        <div id="ai-assistant" class="card" style="margin-bottom: 0;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.5rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--text-main);">
                    🤖 AI Kariyer & Ön Yazı Asistanı
                </h2>
                <span class="badge" style="background: <?= !empty($aiStatus['configured']) ? '#dcfce7; color: #15803d' : '#f1f5f9; color: #475569' ?>; font-size: 0.75rem;">
                    <?= htmlspecialchars($aiStatus['provider'] ?? 'Smart Career Engine') ?>
                </span>
            </div>

            <form action="<?= htmlspecialchars($prefix . '/services/ai-advice') ?>" method="POST">
                <input type="hidden" name="user_id" value="<?= (int)$targetUser['id'] ?>">

                <div class="form-group">
                    <label for="job_posting_id">Hedef İş İlanı</label>
                    <select id="job_posting_id" name="job_posting_id">
                        <?php if (empty($jobPostings)): ?>
                            <option value="">Henüz iş ilanı yok (Genel Profil Analizi)</option>
                        <?php else: ?>
                            <?php foreach ($jobPostings as $job): ?>
                                <option value="<?= (int)$job['id'] ?>" <?= ((int)$job['id'] === (int)$selectedJobId) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($job['title']) ?> — <?= htmlspecialchars($job['company']) ?> (<?= htmlspecialchars($job['location'] ?? 'Remote') ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="goal">Üretilecek İçerik Türü</label>
                    <select id="goal" name="goal">
                        <option value="cover_letter" <?= ($selectedGoal === 'cover_letter') ? 'selected' : '' ?>>
                            ✉️ Başvuru Ön Yazısı (Cover Letter) Oluştur
                        </option>
                        <option value="career_tips" <?= ($selectedGoal === 'career_tips') ? 'selected' : '' ?>>
                            🎯 Kariyer Uyum Analizi & Tavsiyeler
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn" style="width: 100%; justify-content: center;">
                    ✨ AI ile İçerik Üret
                </button>
            </form>

            <?php if (!empty($aiOutput)): ?>
                <div style="margin-top: 1.5rem; background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                        <span class="badge" style="background: #dcfce7; color: #15803d;">
                            📊 Profil Uyum Skoru: %<?= (int)($aiOutput['match_score'] ?? 85) ?>
                        </span>
                        <span style="font-size: 0.78rem; color: var(--text-muted);">
                            Sağlayıcı: <?= htmlspecialchars($aiOutput['provider'] ?? '') ?>
                        </span>
                    </div>
                    <pre style="white-space: pre-wrap; font-family: inherit; font-size: 0.9rem; line-height: 1.65; color: var(--text-main); margin: 0;"><?= htmlspecialchars($aiOutput['generated_text'] ?? '') ?></pre>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
