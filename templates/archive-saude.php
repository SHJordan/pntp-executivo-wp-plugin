<?php
get_header();
echo WK_PNTPE_Public_Renderer::render_archive( 'pntpe_saude' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
get_footer();
