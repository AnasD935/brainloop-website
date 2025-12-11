
document.addEventListener('DOMContentLoaded', () => {
    const quizTextElement = document.querySelector('.quiz_text');
    const answersListElement = document.querySelector('.answers-list');
    const checkAnswerButton = document.querySelector('.correct_answer');

    /**
     * Renders the question and answers on the page.
     */
    function renderQuiz() {
        if (!quizData || !quizData.question_text) {
            quizTextElement.textContent = "Error loading quiz data.";
            return;
        }

        // 1. Set the Question Text
        quizTextElement.textContent = quizData.question_text;

        // 2. Clear existing answers
        answersListElement.innerHTML = '';

        // 3. Generate Answer List Items
        quizData.answers.forEach((answer, index) => {
            const li = document.createElement('li');
            const radioId = `a_${index + 1}`;

            li.innerHTML = `
                <input type="radio" id="${radioId}" name="selection" data-is-correct="${answer.is_correct ? 'true' : 'false'}">
                <label for="${radioId}" class="option_text">${answer.text}</label>
                <svg width="20" height="20">
                    <polyline class="tick" points="4,9 8,13 14,5" />
                </svg>
            `;
            answersListElement.appendChild(li);
        });
    }

    /**
     * Handles the click event for checking the answer.
     */
    function handleCheckAnswer() {
        console.log('handleCheckAnswer called');
        const selectedRadio = document.querySelector('input[name="selection"]:checked');
        const form = document.getElementById('quizForm');
        const questionIdInput = document.getElementById('questionIdInput');
        const selectedAnswerInput = document.getElementById('selectedAnswerInput');
        const isCorrectInput = document.getElementById('isCorrectInput');

        // If no answer is selected, alert the user
        if (!selectedRadio) {
            alert("Please select an answer.");
            return false;
        }

        try {
            // Get the selected answer index and its data
            const selectedIndex = Array.from(document.querySelectorAll('input[name="selection"]')).indexOf(selectedRadio);
            console.log('Selected index:', selectedIndex);
            console.log('quizData.answers:', quizData.answers);
            
            const selectedAnswer = quizData.answers[selectedIndex];
            const isCorrect = selectedAnswer.is_correct;

            // Debug: Log the data being sent
            console.log('Question ID:', quizData.id);
            console.log('Selected Answer ID:', selectedAnswer.id);
            console.log('Is Correct:', isCorrect);
            console.log('Sending is_correct flag:', isCorrect ? '1' : '0');

            // Verify all required values exist
            if (!quizData.id || !selectedAnswer.id) {
                console.error('Missing required data:', {
                    questionId: quizData.id,
                    answerId: selectedAnswer.id
                });
                alert('Error: Missing required data. Please try again.');
                return false;
            }

            // Set the hidden form values
            questionIdInput.value = quizData.id;
            selectedAnswerInput.value = selectedAnswer.id;
            isCorrectInput.value = isCorrect ? '1' : '0';
            
            // Debug: Verify form values before submission
            console.log('Form values before submission:', {
                question_id: questionIdInput.value,
                selected_answer_id: selectedAnswerInput.value,
                is_correct: isCorrectInput.value
            });

            // Show feedback to user
            if (isCorrect) {
                alert("✅ Correct Answer!");
            } else {
                alert("❌ Incorrect Answer!");
            }

            // Highlight the correct answer
            quizData.answers.forEach((answer, index) => {
                if (answer.is_correct) {
                    const correctRadio = document.querySelector(`input[id="a_${index + 1}"]`);
                    if (correctRadio) {
                        const correctLabel = correctRadio.nextElementSibling;
                        if (correctLabel) {
                            correctLabel.style.color = 'rgb(60, 255, 0)';
                            correctLabel.style.fontWeight = 'bold';
                        }
                    }
                }
            });

            // Disable all radio buttons after checking
            document.querySelectorAll('input[name="selection"]').forEach(input => {
                input.disabled = true;
            });

            // Update button text
            checkAnswerButton.textContent = isCorrect ? 'CORRECT!' : 'INCORRECT!';
            
            // Submit the form immediately (removed the timeout to prevent issues)
            form.submit();
            
        } catch (error) {
            console.error('Error in handleCheckAnswer:', error);
            alert('An error occurred while processing your answer. Please try again.');
        }
        
        return false; // Prevent default form submission
    }


    // --- Initialization ---
    renderQuiz();
    checkAnswerButton.addEventListener('click', handleCheckAnswer);
});