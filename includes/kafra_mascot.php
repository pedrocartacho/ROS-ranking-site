<!-- Kafra Mascot Flutuante -->
<style>
.kafra-mascot {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 200px;
    height: auto;
    z-index: 1000;
    transition: transform 0.3s ease;
    cursor: pointer;
    filter: drop-shadow(0 4px 12px rgba(0,0,0,0.4));
}

.kafra-mascot:hover {
    transform: translateY(-15px);
}

.kafra-mascot img {
    width: 100%;
    height: auto;
}

.kafra-speech {
    position: absolute;
    bottom: 105%;
    right: 10px;
    background: white;
    border: 3px solid #333;
    border-radius: 15px;
    padding: 12px 18px;
    margin-bottom: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    display: none;
    max-width: 220px;
    font-size: 13px;
    color: #333;
    font-weight: 500;
    line-height: 1.4;
}

.kafra-speech:after {
    content: '';
    position: absolute;
    bottom: -12px;
    right: 30px;
    width: 0;
    height: 0;
    border-left: 12px solid transparent;
    border-right: 12px solid transparent;
    border-top: 12px solid white;
}

.kafra-mascot:hover .kafra-speech {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Mobile */
@media (max-width: 768px) {
    .kafra-mascot {
        width: 120px;
        bottom: 15px;
        right: 15px;
    }
    .kafra-speech {
        max-width: 150px;
        font-size: 11px;
        padding: 8px 12px;
    }
}
</style>

<div class="kafra-mascot">
    <img src="assets/images/kafra.png" alt="Kafra ROS">
</div>
