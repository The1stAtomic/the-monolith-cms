<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$current_route = isset($_GET['article']) ? 'article' : (isset($_GET['page']) ? $_GET['page'] : 'home');
$site_name = htmlspecialchars($global_settings['site_name'] ?? 'The Monolith');

$contact_success = '';
$contact_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_contact') {
    $name = trim(htmlspecialchars($_POST['name'] ?? ''));
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $message = trim(htmlspecialchars($_POST['message'] ?? ''));

    if (empty($name) || empty($email) || empty($message)) {
        $contact_error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contact_error = "Please provide a valid email address.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $email, $message])) {
            $contact_success = "Thank you, $name. Your message has been securely received. We will be in touch shortly.";
            
            $admin_email_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_email'");
            $admin_email = $admin_email_stmt->fetchColumn() ?: 'truth@themonolith.com';
            
            require_once 'vendor/autoload.php';
            require_once 'src/config.php';

            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = SMTP_PORT;

                $mail->setFrom(SMTP_USER, 'The Monolith System');
                $mail->addAddress($admin_email);
                $mail->addReplyTo($email, $name);

                $mail->isHTML(false);
                $mail->Subject = "New Website Inquiry from: " . $name;
                $mail->Body    = "Transmission Received from: $name\nContact: $email\n\nPayload:\n$message";

                $mail->send();
            } catch (Exception $e) {
                error_log("Mailer Error: {$mail->ErrorInfo}");
            }

        } else {
            $contact_error = "A system error occurred. Please try again later.";
        }
    }
}
?>

<div class="max-w-4xl mx-auto">
    <header
        class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out mb-10 text-center md:text-left border-b border-[#bbcabf] pb-6">
        <h1 class="text-4xl font-bold text-[#161d19] mb-4">Get in Touch</h1>
        <p class="text-[14px] text-[#3c4a42] max-w-2xl">We do not accept physical visitors. For inquiries, corrections
            to reality, or digital transmissions, utilize the encrypted terminal below.</p>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-stretch">

        <div class="reveal-element opacity-0 transition-all duration-[800ms] ease-out flex flex-col gap-4">

            <?php if (!empty($contact_success)): ?>
                <div
                    class="p-4 bg-[#D1FAE5] border border-[#10B981] text-[#065F46] rounded text-[13px] font-bold flex items-start gap-2 shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <p><?php echo $contact_success; ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($contact_error)): ?>
                <div
                    class="p-4 bg-[#ffdad6] border border-[#ba1a1a] text-[#93000a] rounded text-[13px] font-bold flex items-start gap-2 shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <p><?php echo $contact_error; ?></p>
                </div>
            <?php endif; ?>

            <div
                class="bg-white/80 backdrop-blur-sm p-6 rounded-lg border border-[#bbcabf] shadow-sm flex flex-col h-full items-stretch">
                <form method="POST" class="space-y-4 flex flex-col h-full">
                    <input type="hidden" name="action" value="submit_contact">

                    <div
                        class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-100">
                        <label class="block text-[11px] font-bold text-[#161d19] uppercase tracking-wider mb-2"
                            for="name">Full Name</label>
                        <input
                            class="w-full bg-[#F9FAFB] border border-[#bbcabf] rounded px-3 py-2 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-colors"
                            id="name" name="name" placeholder="Subject Name" type="text" required />
                    </div>
                    <div
                        class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-200">
                        <label class="block text-[11px] font-bold text-[#161d19] uppercase tracking-wider mb-2"
                            for="email">Email Address</label>
                        <input
                            class="w-full bg-[#F9FAFB] border border-[#bbcabf] rounded px-3 py-2 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-colors"
                            id="email" name="email" placeholder="transmission@protocol.com" type="email" required />
                    </div>
                    <div
                        class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-300 flex-grow flex flex-col">
                        <label class="block text-[11px] font-bold text-[#161d19] uppercase tracking-wider mb-2"
                            for="message">Message</label>
                        <textarea
                            class="flex-grow w-full bg-[#F9FAFB] border border-[#bbcabf] rounded px-3 py-2 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] resize-none transition-colors min-h-[120px]"
                            id="message" name="message" placeholder="Input sequence here..." required></textarea>
                    </div>

                    <button
                        class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-400 w-full bg-[#10b981] text-white font-bold text-[13px] py-2.5 px-4 rounded hover:bg-[#0e9f6e] transition-colors flex justify-center items-center gap-2 shadow-sm mt-auto"
                        type="submit">
                        <span class="material-symbols-outlined text-[18px]">send</span>
                        Transmit Data
                    </button>
                </form>
            </div>
        </div>

        <div
            class="reveal-element opacity-0 transition-all duration-[800ms] ease-out delay-100 bg-white/80 backdrop-blur-sm rounded-lg border border-[#bbcabf] flex flex-col items-stretch shadow-sm overflow-hidden h-full">

            <div
                class="reveal-element opacity-0 transition-all duration-[1000ms] ease-out delay-200 h-48 w-full border-b border-[#bbcabf] relative bg-[#0a0c0a] overflow-hidden group/map cursor-pointer">

                <a href="https://www.google.com/maps/search/?api=1&query=-77.846,166.676" target="_blank"
                    class="absolute inset-0 z-20 flex items-center justify-center bg-black/50 backdrop-blur-sm opacity-0 group-hover/map:opacity-100 transition-all duration-300">
                    <span
                        class="bg-white text-[#161d19] px-4 py-2 rounded-full font-bold text-[13px] flex items-center gap-2 shadow-lg transform translate-y-4 group-hover/map:translate-y-0 transition-all duration-300">
                        <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                        Open in Google Maps
                    </span>
                </a>

                <div id="radar-canvas" class="absolute inset-0 z-0"></div>

                <div class="absolute inset-0 pointer-events-none z-10 p-3 flex flex-col justify-between">
                    <div class="flex justify-between text-[#10b981] font-mono text-[9px] opacity-60">
                        <span>SYS.TRACKING</span>
                        <span class="animate-pulse">REC</span>
                    </div>
                    <div class="flex justify-between text-[#10b981] font-mono text-[9px] opacity-60">
                        <span>LAT: -77.846</span>
                        <span>LONG: 166.676</span>
                    </div>
                </div>
            </div>

            <div class="p-6 flex flex-col gap-6 flex-grow">
                <h2
                    class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-300 text-[18px] font-bold text-[#161d19] border-b border-[#bbcabf] pb-2 mb-2">
                    Coordinates</h2>

                <div
                    class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-300 flex items-start gap-3">
                    <span class="material-symbols-outlined text-[#6c7a71]">mail</span>
                    <div>
                        <h3 class="text-[11px] font-bold text-[#3c4a42] uppercase tracking-wider">Direct Line</h3>
                        <?php $display_email = $global_settings['admin_email'] ?? 'truth@themonolith.com'; ?>
                        <a class="text-[14px] text-[#006c49] hover:underline font-semibold"
                            href="mailto:<?php echo htmlspecialchars($display_email); ?>">
                            <?php echo htmlspecialchars($display_email); ?>
                        </a>
                    </div>
                </div>

                <div
                    class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-400 flex items-start gap-3">
                    <span class="material-symbols-outlined text-[#6c7a71]">location_on</span>
                    <div>
                        <h3 class="text-[11px] font-bold text-[#3c4a42] uppercase tracking-wider">Physical Site</h3>
                        <p class="text-[14px] text-[#161d19] leading-relaxed">Sector 4, Ross Ice Shelf<br />Antarctica,
                            99999<br /><span class="text-[12px] text-[#575e70] italic">Clearance Level 5 Required</span>
                        </p>
                    </div>
                </div>

                <div
                    class="reveal-element opacity-0 translate-y-4 transition-all duration-[600ms] ease-out delay-500 flex items-start gap-3">
                    <span class="material-symbols-outlined text-[#6c7a71]">satellite_alt</span>
                    <div>
                        <h3 class="text-[11px] font-bold text-[#3c4a42] uppercase tracking-wider">Satellite Relay</h3>
                        <p class="text-[14px] text-[#161d19]">+01 (800) UNKNOWN</p>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const observerOptions = { root: null, rootMargin: '0px', threshold: 0.10 };
        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('opacity-0', 'translate-y-8', 'translate-y-4');
                    entry.target.classList.add('opacity-100', 'translate-y-0');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.reveal-element').forEach(element => {
            observer.observe(element);
        });
    });
</script>

<script type="importmap">
  {
    "imports": {
      "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
      "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
    }
  }
</script>

<script type="module">
    import * as THREE from 'three';

    const container = document.getElementById('radar-canvas');
    const scene = new THREE.Scene();

    scene.fog = new THREE.FogExp2(0x0a0c0a, 0.15);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(container.clientWidth, container.clientHeight);
    container.appendChild(renderer.domElement);

    const camera = new THREE.PerspectiveCamera(60, container.clientWidth / container.clientHeight, 0.1, 100);
    camera.position.set(0, 3, 6);
    camera.lookAt(0, -1, 0);

    const planeGeo = new THREE.PlaneGeometry(20, 20, 40, 40);
    const positionAttribute = planeGeo.attributes.position;
    const vertexData = [];

    for (let i = 0; i < positionAttribute.count; i++) {
        vertexData.push({
            x: positionAttribute.getX(i),
            y: positionAttribute.getY(i),
            z: positionAttribute.getZ(i),
            phase: Math.random() * Math.PI * 2
        });
    }

    const planeMat = new THREE.MeshBasicMaterial({
        color: 0x10b981,
        wireframe: true,
        transparent: true,
        opacity: 0.3
    });
    const plane = new THREE.Mesh(planeGeo, planeMat);
    plane.rotation.x = -Math.PI / 2;
    scene.add(plane);

    const beaconGeo = new THREE.SphereGeometry(0.2, 8, 8);
    const beaconMat = new THREE.MeshBasicMaterial({ color: 0x10b981 });
    const beacon = new THREE.Mesh(beaconGeo, beaconMat);
    beacon.position.set(0, 0, 0);
    scene.add(beacon);

    window.addEventListener('resize', () => {
        if (!container) return;
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    });

    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        const time = clock.getElapsedTime();

        for (let i = 0; i < positionAttribute.count; i++) {
            const data = vertexData[i];
            const wave1 = Math.sin(data.x * 0.5 + time * 0.5);
            const wave2 = Math.cos(data.y * 0.5 + time * 0.3);
            positionAttribute.setZ(i, (wave1 + wave2) * 0.5);
        }
        positionAttribute.needsUpdate = true;

        const scale = 1 + Math.sin(time * 4) * 0.5;
        beacon.scale.set(scale, scale, scale);
        beaconMat.opacity = 1 - (Math.sin(time * 4) * 0.5 + 0.5);
        beaconMat.transparent = true;

        plane.rotation.z = time * 0.05;

        renderer.render(scene, camera);
    }

    animate();
</script>