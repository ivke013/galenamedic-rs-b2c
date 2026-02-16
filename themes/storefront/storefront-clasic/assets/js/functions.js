/**
 * Storefront Classic – glavni JavaScript fajl teme
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        initCategoryDropdown();
        initProductCarousel();
    });

    function initCategoryDropdown() {
        const categoriesButton = document.getElementById('categories-menu-button');
        const categoriesMenu = document.getElementById('categories-menu');
        
        if (!categoriesButton || !categoriesMenu) return;

        // Toggle dropdown on click
        categoriesButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const isVisible = categoriesMenu.style.display === 'block';
            
            if (isVisible) {
                categoriesMenu.style.display = 'none';
                categoriesButton.setAttribute('aria-expanded', 'false');
                categoriesMenu.classList.remove('categories-menu-open');
            } else {
                categoriesMenu.style.display = 'block';
                categoriesButton.setAttribute('aria-expanded', 'true');
                categoriesMenu.classList.add('categories-menu-open');
                setTimeout(initSubmenus, 10);
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!categoriesButton.contains(e.target) && !categoriesMenu.contains(e.target)) {
                categoriesMenu.style.display = 'none';
                categoriesButton.setAttribute('aria-expanded', 'false');
                categoriesMenu.classList.remove('categories-menu-open');
            }
        });

        // Initialize submenus on page load (in case menu is already visible)
        initSubmenus();
    }

    function initSubmenus() {
        const submenuItems = document.querySelectorAll('.menu-item-has-children[data-menu-item]');
        
        submenuItems.forEach((item, index) => {
            const submenu = item.querySelector('.submenu-dropdown');
            if (!submenu) return;

            // Remove any existing listeners by cloning
            const newItem = item.cloneNode(true);
            item.parentNode.replaceChild(newItem, item);
            const newSubmenu = newItem.querySelector('.submenu-dropdown');

            // Show submenu on hover
            newItem.addEventListener('mouseenter', function() {
                newSubmenu.style.display = 'block';
                newSubmenu.style.opacity = '1';
                newSubmenu.style.visibility = 'visible';
            });

            // Hide submenu when leaving item (but check if moving to submenu)
            newItem.addEventListener('mouseleave', function(e) {
                const relatedTarget = e.relatedTarget;
                // If moving to submenu, keep it open
                if (relatedTarget && (newSubmenu.contains(relatedTarget) || newItem.contains(relatedTarget))) {
                    return;
                }
                newSubmenu.style.display = 'none';
                newSubmenu.style.opacity = '0';
                newSubmenu.style.visibility = 'hidden';
            });

            // Keep submenu open when hovering over it
            newSubmenu.addEventListener('mouseenter', function() {
                this.style.display = 'block';
                this.style.opacity = '1';
                this.style.visibility = 'visible';
            });

            // Hide submenu when leaving it
            newSubmenu.addEventListener('mouseleave', function(e) {
                const relatedTarget = e.relatedTarget;
                // If moving back to parent item, keep it open
                if (relatedTarget && (newItem.contains(relatedTarget) || this.contains(relatedTarget))) {
                    return;
                }
                this.style.display = 'none';
                this.style.opacity = '0';
                this.style.visibility = 'hidden';
            });
        });
    }

    function initProductCarousel() {
        const carousel = document.getElementById('product-carousel');
        if (!carousel) return;

        const slides = carousel.querySelectorAll('.carousel-slide');
        const prevBtn = carousel.querySelector('.carousel-prev');
        const nextBtn = carousel.querySelector('.carousel-next');
        const indicators = carousel.querySelectorAll('.carousel-indicator');
        
        let currentSlide = 0;
        const totalSlides = slides.length;

        if (totalSlides <= 1) return;

        function showSlide(index) {
            slides.forEach((slide, i) => {
                slide.classList.toggle('hidden', i !== index);
            });
            indicators.forEach((indicator, i) => {
                indicator.classList.toggle('bg-gray-400', i !== index);
                indicator.classList.toggle('bg-gray-800', i === index);
            });
        }

        function nextSlide() {
            currentSlide = (currentSlide + 1) % totalSlides;
            showSlide(currentSlide);
        }

        function prevSlide() {
            currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
            showSlide(currentSlide);
        }

        if (nextBtn) nextBtn.addEventListener('click', nextSlide);
        if (prevBtn) prevBtn.addEventListener('click', prevSlide);

        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                currentSlide = index;
                showSlide(currentSlide);
            });
        });

        // Auto-play carousel (optional)
        let autoPlayInterval = setInterval(nextSlide, 5000);
        carousel.addEventListener('mouseenter', () => clearInterval(autoPlayInterval));
        carousel.addEventListener('mouseleave', () => {
            autoPlayInterval = setInterval(nextSlide, 5000);
        });

        // Initialize first slide
        showSlide(0);
    }
})();
