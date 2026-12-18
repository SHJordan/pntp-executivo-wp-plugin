<?php
get_header();
echo WK_PNTPE_Public_Renderer::render_archive( 'pntpe_renuncia' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
get_footer();
