<?php
$home_art_stmt = $pdo->query("SELECT slug, title, excerpt, category, publish_date FROM articles ORDER BY publish_date DESC LIMIT 3");
$latest_articles = $home_art_stmt->fetchAll();
?>

<div id="monolith-canvas" class="fixed top-0 left-0 w-full h-full z-0 pointer-events-none"></div>

<section
    class="relative z-10 flex flex-col justify-center items-center md:items-start text-center md:text-left px-6 min-h-[calc(100vh-73px)] max-w-6xl mx-auto w-full py-12">
    <div class="md:max-w-2xl">
        <div
            class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out inline-flex items-center gap-2 px-3 py-1 bg-[#e8f0e9] border border-[#bbcabf] rounded-full text-[11px] font-bold text-[#006c49] uppercase tracking-wider mb-6">
            <span class="w-2 h-2 rounded-full bg-[#10b981] animate-pulse"></span>
            The Singular Source of Truth
        </div>

        <h1
            class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-100 text-5xl md:text-6xl lg:text-7xl font-bold text-[#161d19] mb-6 tracking-tight leading-tight">
            Accept No Substitutes. <br />Trust the Monolith.
        </h1>

        <p
            class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-200 text-lg text-[#3c4a42] mb-10 leading-relaxed max-w-xl md:mx-0 mx-auto">
            We are the truly only source of real, unfiltered news that everybody, their mother, and their infant child
            should follow. Accept no substitutes. We believe in absolute truth over container.
        </p>

        <div
            class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-300 flex flex-col sm:flex-row gap-4 justify-center md:justify-start w-full sm:w-auto">
            <a href="index.php?page=blog"
                class="bg-[#10b981] text-white hover:bg-[#0e9f6e] font-bold px-8 py-3.5 rounded shadow-sm transition-all text-center text-[14px] flex items-center justify-center gap-2">
                Read the Truth <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
            <a href="index.php?page=about"
                class="bg-white text-[#161d19] border border-[#bbcabf] hover:bg-[#e8f0e9] font-bold px-8 py-3.5 rounded transition-all text-center text-[14px]">
                Our Mission
            </a>
        </div>
    </div>
</section>

<section id="benefits"
    class="relative z-10 bg-[#F9FAFB]/90 backdrop-blur-sm border-y border-[#bbcabf] flex flex-col justify-center py-16 md:py-20 px-6 w-full">
    <div class="max-w-6xl mx-auto w-full">
        <div
            class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out flex justify-between items-end mb-10 border-b border-[#bbcabf] pb-3 w-full">
            <h2 class="text-2xl font-bold text-[#161d19]">Why We Are Infallible</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 w-full">
            <div
                class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-100 bg-white border border-[#bbcabf] rounded-xl p-6 hover:border-[#10b981] hover:shadow-md flex flex-col h-full group transition-colors">
                <div
                    class="w-10 h-10 bg-[#e8f0e9] rounded border border-[#bbcabf] flex items-center justify-center mb-5 group-hover:bg-[#10b981] group-hover:border-[#10b981] transition-colors">
                    <span
                        class="material-symbols-outlined text-[20px] text-[#6c7a71] group-hover:text-white transition-colors">verified_user</span>
                </div>
                <h3 class="text-[16px] font-bold text-[#161d19] mb-2">Absolute Verification</h3>
                <p class="text-[13px] text-[#575e70] leading-relaxed">
                    Every piece of data passes through our rigorous, unyielding editorial filter. We dictate the facts
                    so you don't have to think about them.
                </p>
            </div>

            <div
                class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-200 bg-white border border-[#bbcabf] rounded-xl p-6 hover:border-[#10b981] hover:shadow-md flex flex-col h-full group transition-colors">
                <div
                    class="w-10 h-10 bg-[#e8f0e9] rounded border border-[#bbcabf] flex items-center justify-center mb-5 group-hover:bg-[#10b981] group-hover:border-[#10b981] transition-colors">
                    <span
                        class="material-symbols-outlined text-[20px] text-[#6c7a71] group-hover:text-white transition-colors">bolt</span>
                </div>
                <h3 class="text-[16px] font-bold text-[#161d19] mb-2">Instant Dissemination</h3>
                <p class="text-[13px] text-[#575e70] leading-relaxed">
                    Our lightweight, bulletproof architecture ensures that our version of reality reaches your screen
                    faster than any competing narrative.
                </p>
            </div>

            <div
                class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-300 bg-white border border-[#bbcabf] rounded-xl p-6 hover:border-[#10b981] hover:shadow-md flex flex-col h-full group transition-colors">
                <div
                    class="w-10 h-10 bg-[#e8f0e9] rounded border border-[#bbcabf] flex items-center justify-center mb-5 group-hover:bg-[#10b981] group-hover:border-[#10b981] transition-colors">
                    <span
                        class="material-symbols-outlined text-[20px] text-[#6c7a71] group-hover:text-white transition-colors">shield</span>
                </div>
                <h3 class="text-[16px] font-bold text-[#161d19] mb-2">Immutable Ledger</h3>
                <p class="text-[13px] text-[#575e70] leading-relaxed">
                    Powered by a secure PHP/PDO backbone, our archives cannot be rewritten by external forces. History
                    is exactly what we say it is.
                </p>
            </div>
        </div>
    </div>
</section>

<section id="mandates" class="relative z-10 bg-[#F9FAFB] flex flex-col justify-center py-16 md:py-20 px-6 w-full">
    <div class="max-w-6xl mx-auto w-full">
        <div
            class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out flex justify-between items-center mb-10 border-b border-[#bbcabf] pb-3 w-full">
            <h2 class="text-2xl font-bold text-[#161d19]">Latest Mandates</h2>
            <a href="index.php?page=blog"
                class="text-[12px] font-bold text-[#10b981] hover:text-[#006c49] transition-colors flex items-center gap-1 uppercase tracking-wider bg-[#e8f0e9] px-3 py-1.5 rounded border border-[#bbcabf]">
                View All <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 w-full">
            <?php if (count($latest_articles) > 0): ?>
                <?php foreach ($latest_articles as $index => $article): ?>
                    <article
                        class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out bg-white border border-[#bbcabf] rounded-xl overflow-hidden group hover:border-[#10b981] hover:shadow-lg flex flex-col h-full transition-all"
                        style="transition-delay: <?php echo ($index * 100) + 100; ?>ms;">
                        <div class="p-6 flex flex-col flex-grow">
                            <div class="flex items-center justify-between mb-4">
                                <span
                                    class="inline-block px-2 py-1 bg-[#eef6ee] text-[#006c49] text-[10px] font-bold rounded uppercase tracking-widest border border-[#bbcabf]">
                                    <?php echo htmlspecialchars($article['category']); ?>
                                </span>
                                <span class="text-[11px] font-bold text-[#575e70]">
                                    <?php echo date("M d, Y", strtotime($article['publish_date'])); ?>
                                </span>
                            </div>
                            <h3
                                class="text-[16px] font-bold text-[#161d19] mb-2 leading-snug group-hover:text-[#006c49] transition-colors line-clamp-2">
                                <?php echo htmlspecialchars($article['title']); ?>
                            </h3>
                            <p class="text-[13px] text-[#575e70] line-clamp-2 mt-auto mb-5 leading-relaxed">
                                <?php echo htmlspecialchars($article['excerpt']); ?>
                            </p>
                            <a href="index.php?article=<?php echo urlencode($article['slug']); ?>"
                                class="mt-auto pt-4 border-t border-[#e5e7eb] text-[12px] font-bold text-[#006c49] flex items-center gap-1 group-hover:underline">
                                Read Directive <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full py-12 text-center text-[#575e70] bg-[#F9FAFB] rounded-xl border border-[#E5E7EB]">
                    <span class="material-symbols-outlined text-4xl text-[#bbcabf] mb-2">article</span>
                    <p class="font-bold text-[14px]">No mandates issued yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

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
    import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

    const container = document.getElementById('monolith-canvas');
    const scene = new THREE.Scene();

    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(window.innerWidth, window.innerHeight);

    renderer.outputColorSpace = THREE.SRGBColorSpace;

    container.appendChild(renderer.domElement);

    const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 100);
    camera.position.z = 8;

    const ambientLight = new THREE.AmbientLight(0xffffff, 0.8);
    scene.add(ambientLight);

    const keyLight = new THREE.DirectionalLight(0xffffff, 4.0);
    keyLight.position.set(-2, 5, 4);
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0x10b981, 2.0);
    fillLight.position.set(5, -2, 2);
    scene.add(fillLight);

    let monolith;
    const loader = new GLTFLoader();

    loader.load(
        'assets/monolith.glb',
        function (gltf) {
            monolith = gltf.scene;
            monolith.position.set(4, 0, 0);
            monolith.rotation.x = 0.05;
            monolith.rotation.y = -0.4;
            scene.add(monolith);
        },
        undefined,
        function (error) {
            console.error('Failed to load the Monolith:', error);
        }
    );

    const clock = new THREE.Clock();
    let scrollY = window.scrollY;

    window.addEventListener('scroll', () => { scrollY = window.scrollY; });

    window.addEventListener('resize', () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);

        if (monolith) {
            if (window.innerWidth < 1024) {
                monolith.position.set(0, -3, -2);
            } else {
                monolith.position.set(4, 0, 0);
            }
        }
    });

    function animate() {
        requestAnimationFrame(animate);

        if (monolith) {
            const elapsedTime = clock.getElapsedTime();
            monolith.position.y = Math.sin(elapsedTime * 0.5) * 0.1;

            // Parallax Scroll Rotation
            const targetRotationY = -0.4 + (scrollY * 0.001);
            monolith.rotation.y += (targetRotationY - monolith.rotation.y) * 0.05;
        }

        renderer.render(scene, camera);
    }
    animate();
</script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const observerOptions = { root: null, rootMargin: '0px', threshold: 0.15 };
        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('opacity-0', 'translate-y-8');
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