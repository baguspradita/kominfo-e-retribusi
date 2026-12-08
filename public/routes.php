<?php
function public_route_map()
{
    return array(
        '' => array('view' => 'public/home.php'),
        'home' => array('view' => 'public/home.php'),
        'about' => array('view' => 'public/about.php'),
        'berita' => array('view' => 'public/berita.php'),
        'post' => array('view' => 'public/berita.php'),
        'tamu' => array('view' => 'public/tamu.php', 'script' => 'public/js/tamu.js'),
        'tamu/daftar' => array('view' => 'public/tamu.php', 'script' => 'public/js/tamu.js'),
    );
}

function public_resolve_route($route)
{
    $route = trim(strtolower((string) $route), '/');
    $map = public_route_map();

    if (isset($map[$route])) {
        return $map[$route];
    }

    if (preg_match('#^berita/([a-z0-9\-]+)$#', $route, $matches)) {
        return array(
            'view' => 'public/post.php',
            'script' => 'public/js/post.js',
            'params' => array('slug' => $matches[1]),
        );
    }

    return $map[''];
}