// kasir.js - Interactive effects for feminine dashboard
console.log('🌸 Feminine Kasir Dashboard loaded!');

$(document).ready(function() {
    console.log('🎀 Initializing feminine dashboard...');
    
    // Efek hover untuk menu items
    $('.menu-item').on('mouseenter touchstart', function() {
        $(this).css('transform', 'translateX(8px)');
        $(this).css('box-shadow', '0 4px 15px rgba(255, 105, 180, 0.2)');
    }).on('mouseleave touchend', function() {
        $(this).css('transform', 'translateX(0)');
        $(this).css('box-shadow', 'none');
    });
    
    // Efek klik untuk quick actions
    $('.quick-action-btn').on('mousedown touchstart', function() {
        $(this).css('transform', 'scale(0.95)');
    }).on('mouseup touchend', function() {
        $(this).css('transform', 'scale(1.05)');
        setTimeout(() => {
            $(this).css('transform', 'scale(1)');
        }, 150);
    });
    
    // Add sparkle effect to user avatar on click
    $('.user-avatar').on('click', function() {
        $(this).css('background', 'linear-gradient(135deg, #ff1493, #ff69b4)');
        setTimeout(() => {
            $(this).css('background', 'linear-gradient(135deg, var(--pink-primary), #ff1493)');
        }, 500);
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        $('.alert').fadeOut(300, function() {
            $(this).alert('close');
        });
    }, 5000);
    
    console.log('💖 Feminine dashboard initialized successfully!');
});