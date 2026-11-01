<style>
    .seller_type_card {
        width: 100%;
        background: #fff !important
    }
    .seller_type_card:has(input:checked){
        background: var(--primary);
        color: #fff;
        border: unset !important;
        transition: all .2s ease-in-out;
    }
    input, textarea, select {
        border: 1px solid #888 !important;
        border-radius: 8px !important
    }
    
      .category_pref_box {
        position: relative
    }

    .category_pref_box input {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        opacity: 0;
    }

    .category_pref_box:has(input:checked) {
        border: 1px solid var(--primary) !important;
        background: var(--primary);
        color: #fff
    }

    .category_pref_box input[type="checkbox"] {
        position: absolute;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        margin: 0;
        opacity: 0;
        cursor: pointer;
        z-index: -1;
        /* Ensure it captures clicks */
    }
    
    /* Validation styles */


</style>