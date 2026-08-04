</main>
<footer class="border-t border-zinc-200 bg-white">
    <div
        class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 text-sm text-zinc-600 md:flex-row md:items-center md:justify-between"
    >
        <p>&copy; <?php echo esc_html((string) date('Y')); ?> <?php bloginfo('name'); ?></p>
        <nav aria-label="<?php esc_attr_e('Footer navigation', 'project-theme'); ?>">
            <?php
            wp_nav_menu([
                'container' => '',
                'depth' => 1,
                'fallback_cb' => false,
                'menu_class' => 'flex flex-wrap gap-4',
                'theme_location' => 'footer',
            ]);
            ?>
        </nav>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
