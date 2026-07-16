<!-- navbar.php — incluir en todas las páginas -->
<nav class="navbar navbar-expand-lg px-3" style="background:#198754">
    <a class="navbar-brand text-white fw-bold" href="index.php">FarmaSystem</a>

    <!-- Botón hamburguesa para mobile -->
    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="collapse" data-bs-target="#navMenu"
            aria-controls="navMenu" aria-expanded="false" aria-label="Menú">
        <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav ms-auto">
            <li class="nav-item">
                <a class="nav-link text-white" href="medicamentos.php">Medicamentos</a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="ventas.php">Ventas</a>
            </li>
            <?php if (isset($_SESSION['nombre'])): ?>
                <li class="nav-item">
                    <span class="nav-link text-white opacity-75">
                        <?= htmlspecialchars($_SESSION['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link text-white fw-semibold" href="logout.php">Cerrar sesión</a>
            </li>
        </ul>
    </div>
</nav>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>